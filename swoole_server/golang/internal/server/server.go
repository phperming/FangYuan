package server

import (
	"bytes"
	"context"
	"crypto/subtle"
	"encoding/json"
	"fmt"
	"net"
	"net/http/pprof"
	"runtime"
	"strings"
	"sync"
	"sync/atomic"
	"time"

	"github.com/valyala/fasthttp"
	"github.com/valyala/fasthttp/fasthttpadaptor"
	"github.com/valyala/fasthttp/reuseport"

	"sms-api/internal/config"
	"sms-api/internal/errno"
	"sms-api/internal/limiter"
	"sms-api/internal/logger"
	"sms-api/internal/service"
	"sms-api/internal/stats"
	"sms-api/internal/store"
)

// Server 多端口 HTTP 服务（单进程 goroutine 承载高并发，等价替代原来 3 个 httpServer 进程）
type Server struct {
	cfg      *config.Config
	log      *logger.Logger
	svc      *service.Service
	counter  *stats.Counter
	rdb      *store.Redis
	authFail *limiter.AuthFail
	perIP    *limiter.PerSec // 单IP每秒限流，nil=不限（cfg.Server.PerIPQPS<=0）

	servers []*fasthttp.Server
	ln      []net.Listener
	conns   atomic.Int64
	reqs    atomic.Int64
	flushMu sync.Mutex // /task/sync 触发刷统计的并发闸
}

func New(cfg *config.Config, log *logger.Logger, svc *service.Service, counter *stats.Counter, rdb *store.Redis) *Server {
	s := &Server{
		cfg:      cfg,
		log:      log,
		svc:      svc,
		counter:  counter,
		rdb:      rdb,
		authFail: limiter.NewAuthFail(cfg.Auth.FailLimitPerMin, cfg.AuthBlockFor()),
	}
	if cfg.Server.PerIPQPS > 0 {
		s.perIP = limiter.NewPerSec(cfg.Server.PerIPQPS)
	}
	return s
}

// ListenAndServe 在所有配置端口监听；ReusePort=true 时每端口可起多进程水平扩展
func (s *Server) ListenAndServe() error {
	var firstErr error
	for _, port := range s.cfg.Server.Ports {
		var ln net.Listener
		var err error
		addr := fmt.Sprintf("0.0.0.0:%d", port)
		if s.cfg.Server.ReusePort {
			ln, err = reuseport.Listen("tcp4", addr)
		} else {
			ln, err = net.Listen("tcp4", addr)
		}
		if err != nil {
			s.log.Errorf("listen %s failed: %v", addr, err)
			if firstErr == nil {
				firstErr = err
			}
			continue
		}
		srv := &fasthttp.Server{
			Handler:                       s.wrapRecover(s.handler),
			Name:                          "sms-api",
			ReadTimeout:                   time.Duration(s.cfg.Server.ReadTimeout) * time.Millisecond,
			WriteTimeout:                  time.Duration(s.cfg.Server.WriteTimeout) * time.Millisecond,
			IdleTimeout:                   time.Duration(s.cfg.Server.IdleTimeout) * time.Millisecond,
			MaxConnsPerIP:                 s.cfg.Server.MaxConnsPerIP,
			MaxRequestsPerConn:            0,
			DisableHeaderNamesNormalizing: true,
			NoDefaultServerHeader:         true,
			TCPKeepalive:                  true,
			TCPKeepalivePeriod:            30 * time.Second,
		}
		s.servers = append(s.servers, srv)
		s.ln = append(s.ln, ln)
		go func(srv *fasthttp.Server, ln net.Listener, port int) {
			s.log.Infof("HTTP server listening on %s", ln.Addr().String())
			if err := srv.Serve(ln); err != nil {
				s.log.Errorf("serve port %d exit: %v", port, err)
			}
		}(srv, ln, port)
	}
	if firstErr != nil && len(s.servers) == 0 {
		return firstErr
	}
	return nil
}

// Shutdown 优雅退出
func (s *Server) Shutdown() {
	for _, srv := range s.servers {
		_ = srv.Shutdown()
	}
	s.authFail.Close()
}

func (s *Server) wrapRecover(h fasthttp.RequestHandler) fasthttp.RequestHandler {
	return func(ctx *fasthttp.RequestCtx) {
		defer func() {
			if r := recover(); r != nil {
				buf := make([]byte, 4096)
				n := runtime.Stack(buf, false)
				s.log.Errorf("panic: %v\n%s", r, buf[:n])
				ctx.SetStatusCode(fasthttp.StatusInternalServerError)
				ctx.SetBody(errno.JSON(1000, "", nil))
			}
		}()
		s.conns.Add(1)
		h(ctx)
	}
}

// handler 路由 + 鉴权 + 分发
func (s *Server) handler(ctx *fasthttp.RequestCtx) {
	// 单IP限流（QPS 维度；连接维度由 MaxConnsPerIP 兜底）：超阈值拒绝，防单IP刷接口。
	// 放在最前面，/task/sync 等未鉴权端点也被覆盖
	if s.perIP != nil {
		ip := s.clientIP(ctx)
		if !s.perIP.Allow(ip) {
			s.log.Infof("ip_rate_limit ip=%s uri=%s", ip, ctx.URI())
			ctx.SetContentType("application/json; charset=utf-8")
			ctx.SetBody(errno.JSON(429, "请求过于频繁", nil))
			return
		}
	}
	path := string(ctx.Path())
	if path == "/favicon.ico" {
		ctx.SetStatusCode(fasthttp.StatusNoContent)
		return
	}
	if strings.HasPrefix(path, "/debug/pprof") {
		// pprof 暴露堆/goroutine 等运行时细节，仅限本机访问，禁止公网未授权访问
		if !ctx.RemoteIP().IsLoopback() {
			ctx.SetStatusCode(fasthttp.StatusForbidden)
			return
		}
		fasthttpadaptor.NewFastHTTPHandlerFunc(pprof.Index)(ctx)
		return
	}
	if path == "/stats_check" {
		s.handleStatsCheck(ctx)
		return
	}
	if path == "/task/sync" {
		// 未鉴权端点：加并发闸防止被刷成无限 goroutine/Redis 压力
		if s.flushMu.TryLock() {
			go func() {
				defer s.flushMu.Unlock()
				s.FlushStatsNow()
			}()
		}
		ctx.SetBodyString("ok")
		return
	}

	// 解析 post（form 或 JSON body，对齐 PHP OpenApiBase）
	post := map[string]string{}
	ctx.PostArgs().VisitAll(func(k, v []byte) {
		post[string(k)] = string(v)
	})
	if _, ok := post["clientId"]; !ok && len(ctx.PostBody()) > 0 {
		var m map[string]any
		if err := json.Unmarshal(ctx.PostBody(), &m); err == nil {
			for k, v := range m {
				post[k] = toStr(v)
			}
		}
	}

	// 路由：/{module}/{controller}/{action}
	parts := strings.Split(strings.Trim(path, "/"), "/")
	if len(parts) != 3 {
		ctx.SetBodyString("error route")
		return
	}
	controller := normalizeName(parts[1])
	action := normalizeName(parts[2])

	if controller != "openapi" && controller != "registerapi" && controller != "smsapi" && controller != "task" {
		ctx.SetBodyString("error" + parts[1])
		return
	}

	if controller == "task" {
		go s.FlushStatsNow()
		ctx.SetBodyString("ok")
		return
	}

	// 鉴权
	uid, authCode, user := s.auth(ctx, post)
	if authCode > 0 {
		ctx.SetContentType("application/json; charset=utf-8")
		ctx.SetBody(errno.JSON(authCode, "", nil))
		return
	}

	var body []byte
	switch strings.ToLower(action) {
	case "getphone", "getnumber", "order":
		body = s.svc.Order(ctx, post, user)
	case "getcode":
		body = s.svc.PhoneCode(ctx, post, uid)
	case "release":
		body = s.svc.ReleasePhone(ctx, post, uid)
	case "userinfo":
		body = s.svc.UserInfo(ctx, uid)
	case "getprice":
		body = s.svc.GetPrice(ctx, post, uid)
	default:
		ctx.SetBodyString("error" + parts[2])
		return
	}
	ctx.SetContentType("application/json; charset=utf-8")
	ctx.SetBody(body)
	s.reqs.Add(1)
}

// clientIP 取客户端 IP：trust_proxy=true（前面挂可信 LB/Nginx）时取 X-Forwarded-For 第一个 IP，
// 否则用连接对端 IP。XFF 只有可信代理会覆盖时才可信，直连模式信任它会被伪造绕过限流。
func (s *Server) clientIP(ctx *fasthttp.RequestCtx) string {
	if s.cfg.Server.TrustProxy {
		if xff := ctx.Request.Header.Peek("X-Forwarded-For"); len(xff) > 0 {
			ip := xff
			if i := bytes.IndexByte(ip, ','); i >= 0 {
				ip = ip[:i]
			}
			if ip = bytes.TrimSpace(ip); len(ip) > 0 {
				return string(ip)
			}
		}
	}
	return ctx.RemoteIP().String()
}

// auth 用户鉴权（对齐 PHP OpenApiBase::userAuth），返回 uid、错误码（0通过）、用户信息
func (s *Server) auth(ctx *fasthttp.RequestCtx, post map[string]string) (int64, int, *service.User) {
	token := strings.TrimSpace(post["apiKey"])
	uidStr := strings.TrimSpace(post["clientId"])

	// 失败熔断：同一 IP/clientId 失败过多直接拒绝，防在线爆破 apiKey / 遍历 clientId。
	// 被熔断时返回与普通鉴权失败一致（1002），不暴露熔断状态；拒绝也计入失败以续期熔断。
	// 注意：经反向代理部署时 RemoteIP 是代理 IP，阈值需按代理出口规模调大。
	ip := "ip:" + ctx.RemoteIP().String()
	if s.authFail.Blocked(ip) || (uidStr != "" && s.authFail.Blocked("uid:"+uidStr)) {
		s.authFail.Record(ip)
		if uidStr != "" {
			s.authFail.Record("uid:" + uidStr)
		}
		return 0, 1002, nil
	}

	if token == "" || len(token) > 32 {
		return 0, 1002, nil
	}
	if uidStr == "" || !isNumeric(uidStr) || len(uidStr) > 5 {
		return 0, 1003, nil
	}
	var uid int64
	fmt.Sscanf(uidStr, "%d", &uid)

	user, err := s.svc.GetUser(ctx, uid)
	if err != nil || user == nil {
		s.authFail.Record(ip)
		s.authFail.Record("uid:" + uidStr)
		return uid, 1005, nil
	}
	if user.IsIntegralMark == 1 {
		// 本地/Redis 缓存可能滞后：后台充值已清标时立即恢复，仍标记才拦截
		if u2, serr := s.svc.SyncUser(ctx, uid, 0, 0); serr == nil && u2 != nil {
			user = u2
		}
	}
	// 恒定时间比较，避免时序侧信道猜测 apiKey
	if subtle.ConstantTimeCompare([]byte(user.APIToken), []byte(token)) != 1 {
		s.authFail.Record(ip)
		s.authFail.Record("uid:" + uidStr)
		return uid, 1002, nil
	}
	if user.Status != 1 {
		return uid, 1004, nil
	}
	if user.IsIntegralMark == 1 {
		return uid, 1014, nil
	}
	return uid, 0, user
}

// handleStatsCheck 运行状态（对齐 PHP /stats_check）
func (s *Server) handleStatsCheck(ctx *fasthttp.RequestCtx) {
	start := time.Now()
	var m runtime.MemStats
	runtime.ReadMemStats(&m)
	out := map[string]any{
		"goroutines":   runtime.NumGoroutine(),
		"mem_alloc_mb": m.Alloc / 1024 / 1024,
		"conns":        s.conns.Load(),
		"requests":     s.reqs.Load(),
		"flush_ms":     time.Since(start).Milliseconds(),
	}
	b, _ := json.Marshal(out)
	ctx.SetBody(b)
}

// flushStats 立即把统计计数刷入 Redis
func (s *Server) FlushStatsNow() {
	batch := s.counter.SnapshotAndReset()
	if len(batch) == 0 {
		return
	}
	ctx, cancel := context.WithTimeout(context.Background(), 30*time.Second)
	defer cancel()
	if err := s.rdb.SyncCounters(ctx, batch, s.cfg.Stats.BatchSize); err != nil {
		s.log.Errorf("sync counters failed: %v", err)
	}
}

func normalizeName(name string) string {
	name = strings.ReplaceAll(name, "_", "")
	name = strings.ReplaceAll(name, "-", "")
	return strings.ToLower(name)
}

func isNumeric(s string) bool {
	for i := 0; i < len(s); i++ {
		if s[i] < '0' || s[i] > '9' {
			return false
		}
	}
	return len(s) > 0
}

func toStr(v any) string {
	switch t := v.(type) {
	case string:
		return t
	case float64:
		return fmt.Sprint(t)
	case bool:
		if t {
			return "1"
		}
		return "0"
	case nil:
		return ""
	}
	return fmt.Sprint(v)
}
