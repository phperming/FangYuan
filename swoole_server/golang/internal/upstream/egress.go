package upstream

import (
	"errors"
	"fmt"
	"net"
	"strconv"
	"strings"
	"sync/atomic"
)

// egressBindSources 启用"curl_ip 作为出口绑定池"的资源方：curl_ip 为逗号分隔的多个
// 本机网卡IP，请求按轮询绑定其中一个作为源地址（本机多网卡出口，非远程代理，无需端口）。
// 试点：仅资源方18；验证稳定后逐步放开（在 map 里加 source_type 即可）。
var egressBindSources = map[int]bool{18: true}

// bindPool 本机出口网卡IP池：请求逐次轮询绑定
type bindPool struct {
	ips  []string
	next atomic.Uint64
}

func (p *bindPool) pick() string {
	i := p.next.Add(1)
	return p.ips[(i-1)%uint64(len(p.ips))]
}

// parseBindPool 解析 curl_ip：逗号分隔，每项必须是纯 IP（本机网卡地址，不带端口），
// 空白项跳过；全部非法返回 error——配置错误必须可见，不能静默退化为默认网卡出口
func parseBindPool(curlIP string) (*bindPool, error) {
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
	return &bindPool{ips: ips}, nil
}

// pickBind 试点范围内把渠道 curl_ip 解析为出口绑定池并轮询选出一个本机网卡IP。
// 未启用或未配置返回 ""，走原有逻辑（ch.CurlIP 单 IP 绑定或默认网卡直连）。
// 池按 curl_ip 原文缓存，同一渠道配置的所有请求共享轮询序列。
func (c *Client) pickBind(sourceType int, curlIP string) (string, error) {
	curlIP = strings.TrimSpace(curlIP)
	if curlIP == "" || !egressBindSources[sourceType] {
		return "", nil
	}
	c.bindMu.Lock()
	pool, ok := c.bindPools[curlIP]
	if !ok {
		p, err := parseBindPool(curlIP)
		if err != nil {
			c.bindMu.Unlock()
			return "", fmt.Errorf("curl_ip 出口绑定池配置错误: %w", err)
		}
		pool = p
		c.bindPools[curlIP] = pool
	}
	c.bindMu.Unlock()
	return pool.pick(), nil
}
