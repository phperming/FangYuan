package upstream

import (
	"context"
	"fmt"
	"net"
	"net/url"
	"strings"
	"time"

	"github.com/valyala/fasthttp"
)

// DoGetWithHeaders 同 DoGet，额外支持自定义请求头（资源方十八的 X-API-Key 等）
func (c *Client) DoGetWithHeaders(ctx context.Context, sourceType int, reqURL string, headers map[string]string, ch Channel, timeout time.Duration) ([]byte, error) {
	return c.doWithHeaders(ctx, sourceType, "GET", reqURL, nil, nil, headers, ch, timeout)
}

// DoPostJSONWithHeaders 同 DoPostJSON，额外支持自定义请求头（资源方九/十/十五/十七的 sign、X-Api-Token）
func (c *Client) DoPostJSONWithHeaders(ctx context.Context, sourceType int, reqURL string, body []byte, headers map[string]string, ch Channel, timeout time.Duration) ([]byte, error) {
	return c.doWithHeaders(ctx, sourceType, "POST", reqURL, []byte("application/json"), body, headers, ch, timeout)
}

// doWithHeaders 与 client.do 逻辑保持一致，仅额外追加自定义请求头；不改 client.go 的前提下支持资源方的鉴权头
func (c *Client) doWithHeaders(ctx context.Context, sourceType int, method, reqURL string, contentType []byte, body any, headers map[string]string, ch Channel, timeout time.Duration) ([]byte, error) {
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
	for k, v := range headers {
		req.Header.Set(k, v)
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
