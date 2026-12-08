package provider

// 渠道 curl_ip（出口IP）绑定池：curl_ip 为逗号分隔的多个本机网卡IP，
// 试点资源方（18）请求时逐连接轮询绑定池中一个IP作为源地址（本机多网卡出口，
// 非远程代理，无需端口）。验证稳定后可在 egressBindSources 里加 source_type 放开。

import (
	"errors"
	"fmt"
	"net"
	"strconv"
	"strings"
	"sync"
	"time"

	"snowflake-sms/internal/config"
	"snowflake-sms/internal/httpx"
)

// egressBindSources 启用"curl_ip 作为出口绑定池"的资源方。试点：仅资源方18。
var egressBindSources = map[int]bool{18: true}

// parseBindPool 解析 curl_ip 为本机网卡IP池：逗号分隔，每项必须是纯 IP（不带端口），
// 空白项跳过；全部非法返回 error——配置错误必须可见，不能静默退化为默认网卡出口
func parseBindPool(curlIP string) ([]string, error) {
	var ips []string
	for _, item := range strings.Split(curlIP, ",") {
		item = strings.TrimSpace(item)
		if item == "" {
			continue
		}
		if net.ParseIP(item) == nil {
			return nil, errors.New("invalid local nic ip " + strconv.Quote(item))
		}
		ips = append(ips, item)
	}
	if len(ips) == 0 {
		return nil, errors.New("empty bind pool")
	}
	return ips, nil
}

// bindClients curl_ip 原文 -> *httpx.Client（一池一客户端，池内IP逐连接轮询绑定）
var bindClients sync.Map

// clientForSource 按资源方选择请求客户端。
// 试点资源方（18）配置了 curl_ip 时，请求逐连接轮询绑定池中本机网卡IP作为源地址；
// 其余情况保持原语义（clientFor：curl_ip 绑定单个本地网卡，未配置走全局客户端）。
// curl_ip 配置非法返回 error，不静默退化为默认网卡。
func clientForSource(sourceType int, ch Channel) (*httpx.Client, error) {
	curlIP := strings.TrimSpace(ch.CurlIP)
	if !egressBindSources[sourceType] || curlIP == "" {
		return clientFor(ch), nil
	}
	if c, ok := bindClients.Load(curlIP); ok {
		return c.(*httpx.Client), nil
	}
	ips, err := parseBindPool(curlIP)
	if err != nil {
		return nil, fmt.Errorf("curl_ip 出口绑定池配置错误: %w", err)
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
		LocalIPs:            ips,
	})
	actual, _ := bindClients.LoadOrStore(curlIP, c)
	return actual.(*httpx.Client), nil
}
