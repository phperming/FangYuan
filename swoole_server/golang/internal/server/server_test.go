package server

import (
	"bytes"
	"testing"

	"github.com/valyala/fasthttp"

	"sms-api/internal/config"
	"sms-api/internal/logger"
)

func newTestServer(t *testing.T, perIPQPS int, trustProxy bool) *Server {
	t.Helper()
	cfg := &config.Config{}
	cfg.Server.PerIPQPS = perIPQPS
	cfg.Server.TrustProxy = trustProxy
	log := logger.New(t.TempDir(), 64)
	t.Cleanup(log.Close)
	s := New(cfg, log, nil, nil, nil)
	t.Cleanup(s.Shutdown)
	return s
}

// doReq 走 /favicon.ico：在限流之后、且分支不依赖 svc/rdb/counter，可安全验证限流拦截
func doReq(s *Server, xff string) (int, []byte) {
	var ctx fasthttp.RequestCtx
	ctx.Request.SetRequestURI("/favicon.ico")
	if xff != "" {
		ctx.Request.Header.Set("X-Forwarded-For", xff)
	}
	s.handler(&ctx)
	return ctx.Response.StatusCode(), ctx.Response.Body()
}

func TestPerIPRateLimit(t *testing.T) {
	// 0 = 不限：请求全部落到业务分支
	s := newTestServer(t, 0, false)
	for i := 0; i < 5; i++ {
		if code, body := doReq(s, ""); code != fasthttp.StatusNoContent {
			t.Fatalf("unlimited: req %d got code=%d body=%s, want 204", i+1, code, body)
		}
	}

	// limit=2：同 IP 第 3 次被拒，返回统一限流 JSON（对齐项目 HTTP200+业务码风格）
	s2 := newTestServer(t, 2, false)
	for i := 0; i < 2; i++ {
		if code, _ := doReq(s2, ""); code != fasthttp.StatusNoContent {
			t.Fatalf("request %d should pass, got %d", i+1, code)
		}
	}
	if code, body := doReq(s2, ""); code != fasthttp.StatusOK || !bytes.Contains(body, []byte(`"code":429`)) {
		t.Fatalf("3rd request should be rate limited, got code=%d body=%s", code, body)
	}
}

func TestPerIPRateLimitTrustProxy(t *testing.T) {
	// trust_proxy=true：按 XFF 第一个 IP 计数，不同 XFF IP 互不影响
	s := newTestServer(t, 2, true)
	for i := 0; i < 2; i++ {
		if code, _ := doReq(s, "1.2.3.4"); code != fasthttp.StatusNoContent {
			t.Fatalf("xff request %d should pass, got %d", i+1, code)
		}
	}
	if code, body := doReq(s, "1.2.3.4"); code != fasthttp.StatusOK || !bytes.Contains(body, []byte(`"code":429`)) {
		t.Fatalf("3rd request from same xff ip should be limited, got code=%d body=%s", code, body)
	}
	if code, _ := doReq(s, "9.9.9.9"); code != fasthttp.StatusNoContent {
		t.Fatalf("different xff ip should not be affected, got %d", code)
	}

	// trust_proxy=false：忽略 XFF，按连接对端 IP 计为同一 key
	s2 := newTestServer(t, 2, false)
	doReq(s2, "1.2.3.4")
	doReq(s2, "9.9.9.9")
	if code, body := doReq(s2, "7.7.7.7"); code != fasthttp.StatusOK || !bytes.Contains(body, []byte(`"code":429`)) {
		t.Fatalf("direct mode should ignore xff and limit by peer ip, got code=%d body=%s", code, body)
	}
}
