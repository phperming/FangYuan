package provider

import (
	"encoding/json"
	"fmt"
	"net/url"
	"sync"
	"time"

	"snowflake-sms/internal/config"
	"snowflake-sms/internal/httpx"
)

// Channel 渠道配置，对应 PHP 的 channelData ['channel','secretkey','curl_ip']
type Channel struct {
	Channel   string
	SecretKey string
	CurlIP    string
}

var localClients sync.Map // curl_ip -> *httpx.Client，绑定出口 IP 的客户端按 IP 复用

// clientFor 选择请求客户端：PHP 配置了 curl_ip 时对应 curl 的 bind_address 绑定出口 IP
func clientFor(ch Channel) *httpx.Client {
	if ch.CurlIP == "" {
		return httpx.Default()
	}
	if c, ok := localClients.Load(ch.CurlIP); ok {
		return c.(*httpx.Client)
	}
	hc := config.C().HTTP
	c := httpx.New(httpx.Options{
		Timeout:             time.Duration(hc.Timeout) * time.Second,
		DialTimeout:         time.Duration(hc.DialTimeout) * time.Second,
		TLSTimeout:          time.Duration(hc.TLSTimeout) * time.Second,
		MaxIdleConns:        hc.MaxIdleConns,
		MaxIdleConnsPerHost: hc.MaxIdleConnsPerHost,
		MaxConnsPerHost:     hc.MaxConnsPerHost,
		IdleConnTimeout:     time.Duration(hc.IdleConnTimeout) * time.Second,
		DNSCacheTTL:         time.Duration(hc.DNSCacheTTL) * time.Second,
		DNSResolveTimeout:   time.Duration(hc.DNSResolveTimeout) * time.Second,
		LocalIP:             ch.CurlIP,
	})
	actual, _ := localClients.LoadOrStore(ch.CurlIP, c)
	return actual.(*httpx.Client)
}

// httpxGet 对应 PHP requestCurlGet（未使用 curl_ip 的适配器统一走全局客户端）
func httpxGet(u string) ([]byte, error) {
	return httpx.Default().Get(u, nil)
}

// httpxPostForm 未使用 curl_ip 的适配器统一走全局客户端发 form 表单
func httpxPostForm(u string, values url.Values) ([]byte, error) {
	return httpx.Default().PostForm(u, values, nil)
}

// strVal PHP 数组值转字符串，用于 URL 拼接、签名和表单编码
func strVal(v interface{}) string {
	switch t := v.(type) {
	case nil:
		return ""
	case string:
		return t
	case json.Number:
		return t.String()
	default:
		return fmt.Sprintf("%v", t)
	}
}

// decodeMap 对应 PHP json_decode($data, true)，只负责返回顶层 map
func decodeMap(body []byte, err error) (map[string]interface{}, error) {
	if err != nil {
		return nil, err
	}
	return DecodeMap(body)
}

// DecodeMap 字节流解析为顶层 map，导出供 poller 在需要保留原始响应的场景使用
func DecodeMap(body []byte) (map[string]interface{}, error) {
	var m map[string]interface{}
	if err := json.Unmarshal(body, &m); err != nil {
		return nil, err
	}
	return m, nil
}

// decodeStr 返回响应原文，对应 PHP 中不做 json_decode 直接返回字符串的接口
func decodeStr(body []byte, err error) (string, error) {
	if err != nil {
		return "", err
	}
	return string(body), nil
}
