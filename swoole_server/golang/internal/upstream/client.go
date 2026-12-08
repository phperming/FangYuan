package upstream

import (
	"context"
	"crypto/tls"
	"errors"
	"fmt"
	"net"
	"net/url"
	"strings"
	"sync"
	"sync/atomic"
	"time"

	"github.com/valyala/fasthttp"
)

// 全局请求选项：默认超时（各资源方 PHP 里 10~30s 不等，统一在 provider 里指定）
var (
	ErrCircuitOpen     = errors.New("upstream: circuit breaker open")
	ErrTooManyInflight = errors.New("upstream: too many in-flight requests")
)

// Client 高并发上游转发客户端：
// 1) 按 (scheme,host,port,出口IP) 复用 fasthttp.HostClient，连接池化、keep-alive
// 2) 内置本地 DNS 缓存（回答"高并发导致 DNS 解析超时"问题：不经过系统 resolver 风暴）
// 3) 每个资源方独立熔断器 + 并发信号量，防止打爆上游和本机 fd
type Client struct {
	dns      *dnsCache
	mu       sync.Mutex
	hostClis map[string]*fasthttp.HostClient
	dialer   *net.Dialer

	DialTimeout time.Duration // TCP+DNS 总超时
	MaxConns    int           // 单 host 最大连接数
	// ErrorLog 资源方请求失败日志（由 main 注入 logger.Errorf；nil 时静默跳过）
	ErrorLog func(format string, a ...any)
	// RespLog 渠道开启"资源方返回日志"时，把接口返回写入日志（由 main 注入；nil 时静默跳过）
	RespLog func(sourceType int, msg string)
	// HeaderLog 响应头专项日志：命中疑似限流状态码且抓取窗口开启时，把完整响应头写入单独文件（由 main 注入）
	HeaderLog func(sourceType int, msg string)
	// HeadersDebugOn 响应头抓取窗口开关（由 main 注入：redis 键 sms:debug_resp_headers 存在即开启，
	// 键带 5 分钟 TTL 自动过期；nil 时视为关闭）
	HeadersDebugOn func() bool
	// ReqHeaderLog 请求头专项日志：规则同响应头（疑似限流状态码 + 抓取窗口），写另一个单独文件；
	// 鉴权类头的值脱敏为 ***（由 main 注入）
	ReqHeaderLog func(sourceType int, msg string)
	// ReqHeadersDebugOn 请求头抓取窗口开关（redis 键 sms:debug_req_headers，规则同 HeadersDebugOn）
	ReqHeadersDebugOn func() bool

	breakersMu  sync.Mutex
	breakers    map[int]*breaker
	semMu       sync.Mutex
	sems        map[int]chan struct{}
	maxInflight int

	bindMu    sync.Mutex
	bindPools map[string]*bindPool // 按 curl_ip 原文缓存的出口绑定池（轮询序列入池共享）
}

func NewClient(dnsTTL, dialTimeout time.Duration, maxConns, maxInflight int) *Client {
	if maxInflight <= 0 {
		maxInflight = 2000
	}
	c := &Client{
		dns:         newDNSCache(dnsTTL, dialTimeout),
		hostClis:    make(map[string]*fasthttp.HostClient),
		dialer:      &net.Dialer{Timeout: dialTimeout, KeepAlive: 30 * time.Second},
		DialTimeout: dialTimeout,
		MaxConns:    maxConns,
		breakers:    make(map[int]*breaker),
		sems:        make(map[int]chan struct{}),
		maxInflight: maxInflight,
		bindPools:   make(map[string]*bindPool),
	}
	if c.MaxConns <= 0 {
		c.MaxConns = 1024
	}
	return c
}

// breaker 简易熔断器：连续失败 5 次断开 5 秒
type breaker struct {
	failures int32
	until    atomic.Int64
}

func (b *breaker) allow() bool {
	return time.Now().UnixNano() >= b.until.Load()
}

func (b *breaker) onSuccess() {
	atomic.StoreInt32(&b.failures, 0)
}

func (b *breaker) onFailure() {
	if atomic.AddInt32(&b.failures, 1) >= 5 {
		b.until.Store(time.Now().Add(5 * time.Second).UnixNano())
		atomic.StoreInt32(&b.failures, 0)
	}
}

func (c *Client) breakerOf(sourceType int) *breaker {
	c.breakersMu.Lock()
	defer c.breakersMu.Unlock()
	b, ok := c.breakers[sourceType]
	if !ok {
		b = &breaker{}
		c.breakers[sourceType] = b
	}
	return b
}

// acquire 限制单资源方在途请求数，返回释放函数
func (c *Client) acquire(sourceType int) (func(), error) {
	c.semMu.Lock()
	ch, ok := c.sems[sourceType]
	if !ok {
		ch = make(chan struct{}, c.maxInflight)
		c.sems[sourceType] = ch
	}
	c.semMu.Unlock()
	select {
	case ch <- struct{}{}:
		return func() { <-ch }, nil
	default:
		return nil, ErrTooManyInflight
	}
}

// hostClient 获取或创建目标主机的连接池客户端。
// key 含出口绑定IP（空为默认网卡），不同绑定IP各自池化、互不影响。
func (c *Client) hostClient(scheme, hostport, bindIP string) *fasthttp.HostClient {
	key := scheme + "|" + hostport + "|" + bindIP
	c.mu.Lock()
	defer c.mu.Unlock()
	if hc, ok := c.hostClis[key]; ok {
		return hc
	}
	isTLS := scheme == "https"
	hc := &fasthttp.HostClient{
		Addr:                      hostport,
		IsTLS:                     isTLS,
		MaxConns:                  c.MaxConns,
		ReadTimeout:               30 * time.Second,
		WriteTimeout:              30 * time.Second,
		MaxIdleConnDuration:       90 * time.Second,
		MaxConnDuration:           0,
		MaxIdemponentCallAttempts: 1,
		TLSConfig:                 &tls.Config{InsecureSkipVerify: true}, // 对齐 PHP：CURLOPT_SSL_VERIFYPEER 0
		Dial:                      c.dialFunc(bindIP),
	}
	c.hostClis[key] = hc
	return hc
}

// dialFunc 返回带 DNS 缓存 + 出口IP绑定的拨号函数
func (c *Client) dialFunc(bindIP string) fasthttp.DialFunc {
	var localAddr *net.TCPAddr
	if bindIP != "" {
		localAddr = &net.TCPAddr{IP: net.ParseIP(bindIP)}
	}
	return func(addr string) (net.Conn, error) {
		host, port, err := net.SplitHostPort(addr)
		if err != nil {
			return nil, err
		}
		ips, err := c.dns.lookup(host)
		if err != nil {
			return nil, fmt.Errorf("dns lookup %s: %w", host, err)
		}
		var lastErr error
		for _, ip := range ips {
			d := net.Dialer{Timeout: c.DialTimeout, KeepAlive: 30 * time.Second, LocalAddr: localAddr}
			conn, err := d.Dial("tcp", net.JoinHostPort(ip, port))
			if err == nil {
				return conn, nil
			}
			lastErr = err
		}
		return nil, lastErr
	}
}

// logErr 记录资源方请求失败日志。URL 只记 scheme://host/path，不带 query，
// 避免把 token/签名等敏感参数写进日志；耗时从进入 do 开始算（含排队等待）。
func (c *Client) logErr(sourceType int, method, reqURL string, start time.Time, err error) {
	if c.ErrorLog == nil || err == nil {
		return
	}
	target := reqURL
	if u, uerr := url.Parse(reqURL); uerr == nil {
		target = u.Scheme + "://" + u.Host + u.Path
	}
	c.ErrorLog("请求资源方失败 source_type=%d method=%s url=%s cost=%dms err=%v",
		sourceType, method, target, time.Since(start).Milliseconds(), err)
}

// suspiciousStatus 疑似高并发限流/网关异常的状态码，命中才抓完整响应头
func suspiciousStatus(code int) bool {
	switch code {
	case 429, 503, 520: // Too Many Requests / Service Unavailable / Cloudflare 未知错误
		return true
	}
	return false
}

// logHeaders 命中疑似限流状态码（429/503/520）且抓取窗口开启时，把完整响应头写入专项日志（单独文件）。
// 状态码判断收敛在本函数，调用方在任意非 200 分支直接调用即可。
// URL 只记 scheme://host/path（不带 query，避免泄漏 token/签名）；响应头完整记录，总长兜底 4096 字符。
func (c *Client) logHeaders(sourceType int, method, reqURL string, start time.Time, status int, h *fasthttp.ResponseHeader) {
	if c.HeaderLog == nil || c.HeadersDebugOn == nil || !suspiciousStatus(status) || !c.HeadersDebugOn() {
		return
	}
	target := reqURL
	if u, uerr := url.Parse(reqURL); uerr == nil {
		target = u.Scheme + "://" + u.Host + u.Path
	}
	c.HeaderLog(sourceType, fmt.Sprintf("method=%s url=%s cost=%dms status=%d resp_headers=%s",
		method, target, time.Since(start).Milliseconds(), status, flattenRespHeaders(h)))
}

// flattenRespHeaders 响应头压成单行 k: v; k: v 写入专项日志
func flattenRespHeaders(h *fasthttp.ResponseHeader) string {
	var b strings.Builder
	h.VisitAll(func(k, v []byte) {
		if b.Len() > 0 {
			b.WriteString("; ")
		}
		b.Write(k)
		b.WriteString(": ")
		b.Write(v)
	})
	s := []rune(b.String())
	if len(s) > 4096 {
		return string(s[:4096]) + "...(truncated)"
	}
	return string(s)
}

// sensitiveReqHeader 判断请求头是否鉴权敏感（命中只记头名、值脱敏为 ***，防止凭证落日志）
func sensitiveReqHeader(name string) bool {
	n := strings.ToLower(name)
	for _, kw := range []string{"auth", "key", "token", "sign", "secret", "pass", "cookie"} {
		if strings.Contains(n, kw) {
			return true
		}
	}
	return false
}

// logReqHeaders 命中疑似限流状态码且请求头抓取窗口开启时，把请求头写入专项日志（单独文件）。
// 与 logHeaders 规则一致，仅多一步鉴权头脱敏；req.Header 在 DoTimeout 后仍保留实际发送的头（含 fasthttp 默认 UA），可直接读取。
func (c *Client) logReqHeaders(sourceType int, method, reqURL string, start time.Time, status int, h *fasthttp.RequestHeader) {
	if c.ReqHeaderLog == nil || c.ReqHeadersDebugOn == nil || !suspiciousStatus(status) || !c.ReqHeadersDebugOn() {
		return
	}
	target := reqURL
	if u, uerr := url.Parse(reqURL); uerr == nil {
		target = u.Scheme + "://" + u.Host + u.Path
	}
	c.ReqHeaderLog(sourceType, fmt.Sprintf("method=%s url=%s cost=%dms status=%d req_headers=%s",
		method, target, time.Since(start).Milliseconds(), status, flattenReqHeaders(h)))
}

// flattenReqHeaders 请求头压成单行；鉴权敏感头的值替换为 ***
func flattenReqHeaders(h *fasthttp.RequestHeader) string {
	var b strings.Builder
	h.VisitAll(func(k, v []byte) {
		if b.Len() > 0 {
			b.WriteString("; ")
		}
		b.Write(k)
		b.WriteString(": ")
		if sensitiveReqHeader(string(k)) {
			b.WriteString("***")
		} else {
			b.Write(v)
		}
	})
	s := []rune(b.String())
	if len(s) > 4096 {
		return string(s[:4096]) + "...(truncated)"
	}
	return string(s)
}

// logResp 渠道开启记录时（Channel.FetchLog），把资源方接口原始返回写入日志。
// URL 只记 scheme://host/path（不带 query，避免泄漏 token/签名）；响应截断到 2000 字符。
func (c *Client) logResp(sourceType int, method, reqURL string, ch Channel, status int, body []byte) {
	if c.RespLog == nil || !ch.FetchLog {
		return
	}
	target := reqURL
	if u, uerr := url.Parse(reqURL); uerr == nil {
		target = u.Scheme + "://" + u.Host + u.Path
	}
	resp := string(body)
	if len(resp) > 2000 {
		resp = resp[:2000] + "...(truncated)"
	}
	c.RespLog(sourceType, fmt.Sprintf("task_id=%s method=%s url=%s status=%d resp=%s", ch.TaskID, method, target, status, resp))
}

// DoGet GET 请求（对齐 PHP 拼 URL 行为：query 已在 provider 内拼好，原样发送）
func (c *Client) DoGet(ctx context.Context, sourceType int, reqURL string, ch Channel, timeout time.Duration) ([]byte, error) {
	return c.do(ctx, sourceType, "GET", reqURL, nil, nil, ch, timeout)
}

// DoPostForm POST application/x-www-form-urlencoded（对齐 PHP http_build_query：值做 URL 编码）
func (c *Client) DoPostForm(ctx context.Context, sourceType int, reqURL string, form map[string]string, ch Channel, timeout time.Duration) ([]byte, error) {
	return c.do(ctx, sourceType, "POST", reqURL, []byte("application/x-www-form-urlencoded"), form, ch, timeout)
}

// DoPostJSON POST application/json
func (c *Client) DoPostJSON(ctx context.Context, sourceType int, reqURL string, body []byte, ch Channel, timeout time.Duration) ([]byte, error) {
	return c.do(ctx, sourceType, "POST", reqURL, []byte("application/json"), body, ch, timeout)
}

func (c *Client) do(ctx context.Context, sourceType int, method, reqURL string, contentType []byte, body any, ch Channel, timeout time.Duration) ([]byte, error) {
	start := time.Now()
	br := c.breakerOf(sourceType)
	if !br.allow() {
		return nil, ErrCircuitOpen
	}
	release, err := c.acquire(sourceType)
	if err != nil {
		return nil, err
	}
	defer release()

	u, err := url.Parse(reqURL)
	if err != nil {
		return nil, err
	}
	scheme := strings.ToLower(u.Scheme)
	if scheme != "http" && scheme != "https" {
		return nil, fmt.Errorf("unsupported scheme %q", u.Scheme)
	}
	hostport := u.Host
	if _, _, err := net.SplitHostPort(hostport); err != nil {
		if scheme == "https" {
			hostport = net.JoinHostPort(hostport, "443")
		} else {
			hostport = net.JoinHostPort(hostport, "80")
		}
	}

	// 试点资源方配置了 curl_ip（出口绑定池）时，轮询选出一个本机网卡IP作为源地址；
	// 其余情况 bindIP 保持 ch.CurlIP 原值（单 IP 绑定或空=默认网卡）
	bindIP := ch.CurlIP
	if ip, err := c.pickBind(sourceType, ch.CurlIP); err != nil {
		return nil, err
	} else if ip != "" {
		bindIP = ip
	}
	hc := c.hostClient(scheme, hostport, bindIP)

	req := fasthttp.AcquireRequest()
	resp := fasthttp.AcquireResponse()
	defer fasthttp.ReleaseRequest(req)
	defer fasthttp.ReleaseResponse(resp)

	req.Header.SetMethod(method)
	req.SetRequestURI(reqURL)
	if contentType != nil {
		req.Header.SetContentType(string(contentType))
	}
	switch v := body.(type) {
	case map[string]string:
		args := req.PostArgs()
		for k, val := range v {
			args.Set(k, val)
		}
	case []byte:
		req.SetBody(v)
	}

	if timeout <= 0 {
		timeout = 15 * time.Second
	}
	err = hc.DoTimeout(req, resp, timeout)
	if err != nil {
		br.onFailure()
		c.logErr(sourceType, method, reqURL, start, err)
		return nil, err
	}
	if resp.StatusCode() != fasthttp.StatusOK {
		br.onFailure()
		c.logResp(sourceType, method, reqURL, ch, resp.StatusCode(), resp.Body())
		c.logHeaders(sourceType, method, reqURL, start, resp.StatusCode(), &resp.Header)
		c.logReqHeaders(sourceType, method, reqURL, start, resp.StatusCode(), &req.Header)
		err := fmt.Errorf("upstream http status %d", resp.StatusCode())
		c.logErr(sourceType, method, reqURL, start, err)
		return nil, err
	}
	br.onSuccess()
	out := make([]byte, len(resp.Body()))
	copy(out, resp.Body())
	c.logResp(sourceType, method, reqURL, ch, fasthttp.StatusOK, out)
	return out, nil
}

// dnsCache 本地 DNS 缓存：高并发下避免对系统 resolver 造成压力（需求4的核心方案）
type dnsCache struct {
	r       *net.Resolver
	ttl     time.Duration
	mu      sync.Mutex
	entries map[string]dnsEntry
}

type dnsEntry struct {
	ips []string
	exp time.Time
}

func newDNSCache(ttl, timeout time.Duration) *dnsCache {
	if ttl <= 0 {
		ttl = 5 * time.Minute
	}
	return &dnsCache{
		r:       &net.Resolver{PreferGo: true, Dial: nil},
		ttl:     ttl,
		entries: make(map[string]dnsEntry),
	}
}

func (d *dnsCache) lookup(host string) ([]string, error) {
	if ip := net.ParseIP(host); ip != nil {
		return []string{host}, nil
	}
	d.mu.Lock()
	if e, ok := d.entries[host]; ok && time.Now().Before(e.exp) {
		ips := e.ips
		d.mu.Unlock()
		return ips, nil
	}
	d.mu.Unlock()

	ctx, cancel := context.WithTimeout(context.Background(), 5*time.Second)
	defer cancel()
	addrs, err := d.r.LookupIPAddr(ctx, host)
	if err != nil {
		return nil, err
	}
	if len(addrs) == 0 {
		return nil, errors.New("no addresses")
	}
	ips := make([]string, 0, len(addrs))
	for _, a := range addrs {
		if v4 := a.IP.To4(); v4 != nil {
			ips = append(ips, v4.String())
		} else {
			ips = append(ips, a.IP.String())
		}
	}
	d.mu.Lock()
	d.entries[host] = dnsEntry{ips: ips, exp: time.Now().Add(d.ttl)}
	d.mu.Unlock()
	return ips, nil
}
