// Package httpx 高并发场景优化的 HTTP 客户端。
//
// 背景：原 PHP + Swoole 方案在高并发请求资源方接口时，每次 cURL 请求都独立做
// DNS 解析，大量并发下本机 DNS 解析超时，导致大量请求发不出去。
// 本包的优化手段：
//  1. DNS 缓存：自定义 DialContext，域名解析结果缓存 TTL 秒，命中缓存直接拨号，
//     从根本上消除高并发下的重复 DNS 查询；解析失败兜底重试一次。
//  2. 连接池复用：单主机大量空闲连接复用，避免 TCP/TLS 重复握手。
//  3. 全链路超时控制：拨号、TLS、总超时层层兜底。
package httpx

import (
	"context"
	"crypto/tls"
	"encoding/json"
	"fmt"
	"io"
	"net"
	"net/http"
	"net/url"
	"strings"
	"sync"
	"sync/atomic"
	"time"

	"snowflake-sms/internal/config"
	"snowflake-sms/internal/core"
)

// dnsEntry DNS 缓存条目
type dnsEntry struct {
	ips     []net.IP
	expire  time.Time
	lastIdx uint32 // round-robin 游标
}

// dnsCache 并发安全的 DNS 缓存
type dnsCache struct {
	mu       sync.RWMutex
	entries  map[string]*dnsEntry
	resolver *net.Resolver
	ttl      time.Duration
	timeout  time.Duration
}

func newDNSCache(ttl, timeout time.Duration) *dnsCache {
	return &dnsCache{
		entries:  make(map[string]*dnsEntry),
		resolver: net.DefaultResolver,
		ttl:      ttl,
		timeout:  timeout,
	}
}

// lookup 查询域名 IP，优先缓存
func (c *dnsCache) lookup(host string) ([]net.IP, error) {
	now := time.Now()

	c.mu.RLock()
	e, ok := c.entries[host]
	c.mu.RUnlock()
	if ok && now.Before(e.expire) && len(e.ips) > 0 {
		return e.ips, nil
	}

	ctx, cancel := context.WithTimeout(context.Background(), c.timeout)
	defer cancel()
	ips, err := c.resolver.LookupIPAddr(ctx, host)
	if err != nil || len(ips) == 0 {
		// 解析失败：缓存未过期则继续用旧值兜底，避免单点 DNS 抖动直接打挂请求
		if ok && len(e.ips) > 0 {
			core.Logf("api", "DNS 解析失败使用缓存兜底, host=%s, err=%v", host, err)
			return e.ips, nil
		}
		if err == nil {
			err = fmt.Errorf("no ip found for host %s", host)
		}
		return nil, err
	}

	ipList := make([]net.IP, 0, len(ips))
	for _, ia := range ips {
		ipList = append(ipList, ia.IP)
	}

	c.mu.Lock()
	c.entries[host] = &dnsEntry{ips: ipList, expire: now.Add(c.ttl)}
	c.mu.Unlock()
	return ipList, nil
}

// dialContext 使用缓存 IP 建立连接（round-robin），端口取自 addr
func (c *dnsCache) dialContext(ctx context.Context, network, addr string) (net.Conn, error) {
	host, port, err := net.SplitHostPort(addr)
	if err != nil {
		return nil, err
	}
	// IP 字面量直接连接
	if ip := net.ParseIP(host); ip != nil {
		var d net.Dialer
		return d.DialContext(ctx, network, addr)
	}

	ips, err := c.lookup(host)
	if err != nil {
		return nil, fmt.Errorf("dns lookup %s failed: %w", host, err)
	}

	c.mu.RLock()
	e := c.entries[host]
	c.mu.RUnlock()

	var lastErr error
	start := 0
	if e != nil && len(e.ips) > 0 {
		start = int(atomic.AddUint32(&e.lastIdx, 1))
	}
	for i := 0; i < len(ips); i++ {
		idx := (start + i) % len(ips)
		ip := ips[idx]
		d := net.Dialer{}
		conn, err := d.DialContext(ctx, network, net.JoinHostPort(ip.String(), port))
		if err == nil {
			return conn, nil
		}
		lastErr = err
		// 上下文取消/超时立即返回，不再重试其它 IP
		if ctx.Err() != nil {
			return nil, err
		}
	}
	return nil, fmt.Errorf("dial %s failed: %w", addr, lastErr)
}

// Client 包装 http.Client
type Client struct {
	hc       *http.Client
	dns      *dnsCache
	localIP  atomic.Value // string，绑定的出口网卡 IP，空表示不绑定
	bindIPs  []net.IP     // 出口绑定池（LocalIPs 的解析结果），新建连接时轮询绑定源地址
	bindNext atomic.Uint64
	name     string
}

// Options 客户端构造参数
type Options struct {
	Timeout             time.Duration // 总超时
	DialTimeout         time.Duration
	TLSTimeout          time.Duration
	MaxIdleConns        int
	MaxIdleConnsPerHost int
	MaxConnsPerHost     int
	IdleConnTimeout     time.Duration
	DNSCacheTTL         time.Duration
	DNSResolveTimeout   time.Duration
	LocalIP             string // 出口 IP（对应渠道 curl_ip 配置），绑定本地网卡地址发起请求
	// LocalIPs 出口绑定池：逗号分隔 curl_ip（本机多网卡IP）的解析结果，
	// 每次新建连接轮询绑定其中一个作为源地址；优先于 LocalIP
	LocalIPs []string
}

var (
	defaultClient *Client
	initOnce      sync.Once
)

// Default 返回全局默认客户端（按 config.yaml http 配置构建）
func Default() *Client {
	initOnce.Do(func() {
		c := config.C().HTTP
		defaultClient = New(Options{
			Timeout:             time.Duration(c.Timeout) * time.Second,
			DialTimeout:         time.Duration(c.DialTimeout) * time.Second,
			TLSTimeout:          time.Duration(c.TLSTimeout) * time.Second,
			MaxIdleConns:        c.MaxIdleConns,
			MaxIdleConnsPerHost: c.MaxIdleConnsPerHost,
			MaxConnsPerHost:     c.MaxConnsPerHost,
			IdleConnTimeout:     time.Duration(c.IdleConnTimeout) * time.Second,
			DNSCacheTTL:         time.Duration(c.DNSCacheTTL) * time.Second,
			DNSResolveTimeout:   time.Duration(c.DNSResolveTimeout) * time.Second,
		})
	})
	return defaultClient
}

// New 创建自定义客户端
func New(opt Options) *Client {
	dns := newDNSCache(opt.DNSCacheTTL, opt.DNSResolveTimeout)

	c := &Client{dns: dns}

	tr := &http.Transport{
		// DNS 缓存 + 拨号
		DialContext: func(ctx context.Context, network, addr string) (net.Conn, error) {
			host, port, err := net.SplitHostPort(addr)
			if err != nil {
				return nil, err
			}
			// 绑定出口 IP（本机网卡地址）：LocalIPs 池逐连接轮询 > LocalIP 单值
			if lip := c.bindIP(); lip != nil {
				la := &net.TCPAddr{IP: lip}
				if ip := net.ParseIP(host); ip != nil {
					ra := &net.TCPAddr{IP: ip, Port: mustAtoi(port)}
					d := net.Dialer{Timeout: opt.DialTimeout, KeepAlive: 30 * time.Second, LocalAddr: la}
					return d.DialContext(ctx, network, ra.String())
				}
				ips, err := dns.lookup(host)
				if err != nil {
					return nil, err
				}
				var lastErr error
				for _, ip := range ips {
					ra := &net.TCPAddr{IP: ip, Port: mustAtoi(port)}
					d := net.Dialer{Timeout: opt.DialTimeout, KeepAlive: 30 * time.Second, LocalAddr: la}
					conn, err := d.DialContext(ctx, network, ra.String())
					if err == nil {
						return conn, nil
					}
					lastErr = err
				}
				return nil, lastErr
			}
			return dns.dialContext(ctx, network, addr)
		},
		MaxIdleConns:          opt.MaxIdleConns,
		MaxIdleConnsPerHost:   opt.MaxIdleConnsPerHost,
		MaxConnsPerHost:       opt.MaxConnsPerHost,
		IdleConnTimeout:       opt.IdleConnTimeout,
		TLSHandshakeTimeout:   opt.TLSTimeout,
		ExpectContinueTimeout: 1 * time.Second,
		DisableKeepAlives:     false,
		TLSClientConfig:       &tls.Config{InsecureSkipVerify: true}, // 对齐原 PHP 不校验证书
	}

	c.hc = &http.Client{Transport: tr, Timeout: opt.Timeout, CheckRedirect: redirectPolicy}
	if len(opt.LocalIPs) > 0 {
		ips := make([]net.IP, 0, len(opt.LocalIPs))
		for _, s := range opt.LocalIPs {
			if ip := net.ParseIP(s); ip != nil {
				ips = append(ips, ip)
			}
		}
		if len(ips) > 0 {
			c.bindIPs = ips
		}
	} else if opt.LocalIP != "" {
		c.localIP.Store(opt.LocalIP)
	}
	return c
}

// bindIP 返回本次连接应绑定的本机网卡IP：LocalIPs 池轮询，其次 LocalIP 单值，nil 表示默认网卡
func (c *Client) bindIP() net.IP {
	if len(c.bindIPs) > 0 {
		i := c.bindNext.Add(1)
		return c.bindIPs[(i-1)%uint64(len(c.bindIPs))]
	}
	if v := c.localIP.Load(); v != nil {
		return localIPFrom(v.(string))
	}
	return nil
}

func redirectPolicy(req *http.Request, via []*http.Request) error {
	if len(via) >= 10 {
		return fmt.Errorf("stopped after 10 redirects")
	}
	return nil
}

func localIPFrom(s string) net.IP {
	if s == "" {
		return nil
	}
	return net.ParseIP(s)
}

func mustAtoi(s string) int {
	n := 0
	for _, ch := range s {
		if ch < '0' || ch > '9' {
			return 0
		}
		n = n*10 + int(ch-'0')
	}
	return n
}

// HTTPClient 暴露原生 client（回调等场景）
func (c *Client) HTTPClient() *http.Client { return c.hc }

// Do 执行请求
func (c *Client) Do(req *http.Request) (*http.Response, error) {
	return c.hc.Do(req)
}

// Get 发起 GET 请求，返回响应 body
func (c *Client) Get(url string, headers map[string]string) ([]byte, error) {
	req, err := http.NewRequest(http.MethodGet, url, nil)
	if err != nil {
		return nil, err
	}
	for k, v := range headers {
		req.Header.Set(k, v)
	}
	return c.doRead(req)
}

// PostForm 发起 application/x-www-form-urlencoded 请求（对齐 requestCurlPOST）
func (c *Client) PostForm(urlStr string, data url.Values, headers map[string]string) ([]byte, error) {
	if headers == nil {
		headers = map[string]string{}
	}
	if _, ok := headers["Content-Type"]; !ok {
		headers["Content-Type"] = "application/x-www-form-urlencoded"
	}
	req, err := http.NewRequest(http.MethodPost, urlStr, strings.NewReader(data.Encode()))
	if err != nil {
		return nil, err
	}
	for k, v := range headers {
		req.Header.Set(k, v)
	}
	return c.doRead(req)
}

// PostJSON 发起 application/json 请求（对齐 requestCurlPOSTRaw）
func (c *Client) PostJSON(urlStr string, body interface{}, headers map[string]string) ([]byte, error) {
	var reader io.Reader
	switch v := body.(type) {
	case nil:
	case string:
		reader = strings.NewReader(v)
	case []byte:
		reader = strings.NewReader(string(v))
	default:
		bs, err := json.Marshal(body)
		if err != nil {
			return nil, err
		}
		reader = strings.NewReader(string(bs))
	}
	if headers == nil {
		headers = map[string]string{}
	}
	if _, ok := headers["Content-Type"]; !ok {
		headers["Content-Type"] = "application/json"
	}
	req, err := http.NewRequest(http.MethodPost, urlStr, reader)
	if err != nil {
		return nil, err
	}
	for k, v := range headers {
		req.Header.Set(k, v)
	}
	return c.doRead(req)
}

func (c *Client) doRead(req *http.Request) ([]byte, error) {
	req.Header.Set("Accept-Encoding", "gzip")
	resp, err := c.hc.Do(req)
	if err != nil {
		return nil, err
	}
	defer resp.Body.Close()
	var reader io.Reader = resp.Body
	if resp.Header.Get("Content-Encoding") == "gzip" {
		// http.Client 默认不自动解压手动设置的 gzip，这里借助压缩包读取
		reader = newGzipReader(resp.Body)
	}
	return io.ReadAll(reader)
}
