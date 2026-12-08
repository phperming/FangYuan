package upstream

import (
	"context"
	"fmt"
	"net"
	"strings"
	"sync"
	"testing"
	"time"

	"github.com/valyala/fasthttp"
)

// loopbackServer 本地测试服务器：记录每个请求的远端地址（客户端绑定源IP的体现），
// 并强制短连接让每个请求都重新拨号
type loopbackServer struct {
	ln net.Listener

	mu      sync.Mutex
	remotes []string
}

func newLoopbackServer(t *testing.T) *loopbackServer {
	t.Helper()
	ln, err := net.Listen("tcp", "127.0.0.1:0")
	if err != nil {
		t.Fatalf("listen: %v", err)
	}
	s := &loopbackServer{ln: ln}
	go func() {
		_ = fasthttp.Serve(ln, func(ctx *fasthttp.RequestCtx) {
			s.mu.Lock()
			s.remotes = append(s.remotes, ctx.RemoteIP().String())
			s.mu.Unlock()
			ctx.Response.Header.Set("Connection", "close")
			ctx.WriteString("ok")
		})
	}()
	t.Cleanup(func() { s.ln.Close() })
	return s
}

func (s *loopbackServer) url() string { return "http://" + s.ln.Addr().String() + "/x" }

func (s *loopbackServer) seen() []string {
	s.mu.Lock()
	defer s.mu.Unlock()
	out := make([]string, len(s.remotes))
	copy(out, s.remotes)
	return out
}

func TestParseBindPool(t *testing.T) {
	cases := []struct {
		in      string
		want    []string
		wantErr bool
	}{
		{in: "1.1.1.1", want: []string{"1.1.1.1"}},
		{in: " 186.241.66.125 , 186.241.66.126 ,,", want: []string{"186.241.66.125", "186.241.66.126"}},
		{in: "", wantErr: true},             // 空串
		{in: "  , ", wantErr: true},         // 全是空白项
		{in: "1.1.1.1:8080", wantErr: true}, // 绑定池是纯网卡IP，不允许带端口
		{in: "abc", wantErr: true},          // 非法 IP
		{in: "1.1.1.1, bad", wantErr: true}, // 含非法项
	}
	for _, c := range cases {
		pool, err := parseBindPool(c.in)
		if c.wantErr {
			if err == nil {
				t.Errorf("parseBindPool(%q) 期望报错，实际 %v", c.in, pool.ips)
			}
			continue
		}
		if err != nil {
			t.Errorf("parseBindPool(%q) 报错: %v", c.in, err)
			continue
		}
		if fmt.Sprint(pool.ips) != fmt.Sprint(c.want) {
			t.Errorf("parseBindPool(%q) = %v, want %v", c.in, pool.ips, c.want)
		}
	}
}

func TestBindPoolRoundRobin(t *testing.T) {
	pool, err := parseBindPool("1.1.1.1,2.2.2.2,3.3.3.3")
	if err != nil {
		t.Fatal(err)
	}
	counts := map[string]int{}
	for i := 0; i < 300; i++ {
		counts[pool.pick()]++
	}
	for _, ip := range []string{"1.1.1.1", "2.2.2.2", "3.3.3.3"} {
		if counts[ip] != 100 {
			t.Errorf("轮询分布不均: %s 命中 %d 次，期望 100", ip, counts[ip])
		}
	}
	if pool.pick() != "1.1.1.1" {
		t.Error("300 次后序列未回到第一个IP")
	}
}

func TestPickBindGate(t *testing.T) {
	c := NewClient(300*time.Second, 3*time.Second, 64, 64)

	// 试点资源方18：配置生效，轮询选出一个绑定IP
	ip, err := c.pickBind(18, "1.1.1.1,2.2.2.2")
	if err != nil {
		t.Fatal(err)
	}
	if ip != "1.1.1.1" && ip != "2.2.2.2" {
		t.Errorf("pickBind(18) = %q", ip)
	}
	// 同一 curl_ip 复用同一池：两次 pick 应轮询到不同IP
	ip2, _ := c.pickBind(18, "1.1.1.1,2.2.2.2")
	if ip == ip2 {
		t.Errorf("同一池未轮询: 两次都选中 %q", ip)
	}

	// 未试点资源方：不启用绑定池（保持原有语义）
	if got, err := c.pickBind(17, "1.1.1.1"); err != nil || got != "" {
		t.Errorf("pickBind(17) = %q, %v; 期望 \"\", nil", got, err)
	}
	// 未配置 curl_ip：不启用
	if got, err := c.pickBind(18, "  "); err != nil || got != "" {
		t.Errorf("pickBind(18, 空) = %q, %v; 期望 \"\", nil", got, err)
	}
	// 配置非法：报错且不入池
	if _, err := c.pickBind(18, "bad-ip"); err == nil {
		t.Error("pickBind(18, bad-ip) 期望报错")
	}
}

// TestDoWithBindPool 端到端：请求按轮询绑定池中IP作为源地址（服务端看到的远端IP即绑定IP）
func TestDoWithBindPool(t *testing.T) {
	srv := newLoopbackServer(t)
	c := NewClient(300*time.Second, 3*time.Second, 64, 64)
	ch := Channel{CurlIP: "127.0.0.1, 127.0.0.2"} // 环回池：两个IP都可在本机绑定

	for i := 0; i < 4; i++ {
		body, err := c.DoGet(context.Background(), 18, srv.url(), ch, 5*time.Second)
		if err != nil {
			t.Fatalf("第 %d 次请求失败: %v", i+1, err)
		}
		if string(body) != "ok" {
			t.Fatalf("响应体 = %q", body)
		}
	}
	remotes := srv.seen()
	want := []string{"127.0.0.1", "127.0.0.2", "127.0.0.1", "127.0.0.2"}
	if fmt.Sprint(remotes) != fmt.Sprint(want) {
		t.Errorf("服务端看到的远端IP = %v, 期望轮询 %v（请求未按池绑定源地址）", remotes, want)
	}
}

// TestDoWithBindPoolNotLocal 端到端：池中IP不在本机网卡上时，请求失败且错误可见
func TestDoWithBindPoolNotLocal(t *testing.T) {
	srv := newLoopbackServer(t)
	c := NewClient(300*time.Second, 3*time.Second, 64, 64)
	ch := Channel{CurlIP: "203.0.113.10"} // TEST-NET-3，非本机地址，绑定必失败
	_, err := c.DoGet(context.Background(), 18, srv.url(), ch, 5*time.Second)
	if err == nil {
		t.Fatal("绑定非本机IP应请求失败")
	}
	if !strings.Contains(err.Error(), "bind") && !strings.Contains(err.Error(), "assign") {
		t.Errorf("期望绑定类错误，实际: %v", err)
	}
}
