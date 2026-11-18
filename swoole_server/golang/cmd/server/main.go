package main

import (
	"context"
	"flag"
	"fmt"
	"os"
	"os/signal"
	"syscall"
	"time"

	_ "time/tzdata"

	"sms-api/internal/cache"
	"sms-api/internal/config"
	"sms-api/internal/limiter"
	"sms-api/internal/logger"
	"sms-api/internal/server"
	"sms-api/internal/service"
	"sms-api/internal/stats"
	"sms-api/internal/store"
	"sms-api/internal/upstream"
)

// sms-api Go 版接码平台转发服务（原 PHP+Swoole httpServer 重构）
// 用法: server -conf configs/config.yaml [-mock] [-mock-delay 50ms]
func main() {
	confPath := flag.String("conf", "configs/config.yaml", "配置文件路径")
	mock := flag.Bool("mock", false, "注册 mock 资源方 source_type=99（压测/联调）")
	mockDelay := flag.Duration("mock-delay", 0, "mock 资源方下单延迟（模拟上游 RT）")
	flag.Parse()

	cfg, err := config.Load(*confPath)
	if err != nil {
		fmt.Println("load config failed:", err)
		os.Exit(1)
	}

	log := logger.New(cfg.Log.Dir, cfg.Log.AsyncChanSize)
	defer log.Close()

	// Redis
	rdb := store.NewRedis(cfg.Redis.Addrs, cfg.Redis.Password, cfg.Redis.DB,
		cfg.Redis.PoolSize, cfg.Redis.MinIdle, cfg.Redis.DialTimeout, cfg.Redis.ReadTimeout)
	ctx, cancel := context.WithTimeout(context.Background(), 5*time.Second)
	if err := rdb.Ping(ctx); err != nil {
		fmt.Println("redis ping failed:", err)
		cancel()
		os.Exit(1)
	}
	cancel()

	// MySQL
	db, err := store.NewMySQL(cfg.MySQLDSN(), cfg.MySQL.MaxOpenConns, cfg.MySQL.MaxIdleConns, cfg.MySQL.ConnMaxLifetime)
	if err != nil {
		fmt.Println("mysql connect failed:", err)
		os.Exit(1)
	}
	defer db.Close()

	// 本地组件
	local := cache.NewLocal()
	counter := stats.NewCounter()
	lm := limiter.NewPerUser(10)

	// 上游客户端 + 资源方
	upcli := upstream.NewClient(
		time.Duration(cfg.Upstream.DNScacheTTL)*time.Second,
		cfg.DialTimeout(),
		cfg.Upstream.MaxConns,
		cfg.Upstream.MaxInflight,
	)
	upcli.ErrorLog = log.Errorf // 资源方请求失败写 app_error.log（按天目录）
	upcli.RespLog = func(sourceType int, msg string) {
		log.Info(fmt.Sprintf("api_%d", sourceType), msg) // 资源方返回日志写 app_api_<资源方>.log（按天目录）
	}
	providers := upstream.BuiltinProviders(upcli)
	if *mock {
		if *mockDelay > 0 {
			providers[99] = upstream.NewMockDelayProvider(*mockDelay)
		} else {
			providers[99] = upstream.NewMockProvider()
		}
		log.Info("main", "mock provider registered, source_type=99")
	}

	svc := service.New(cfg, log, rdb, db, local, counter, lm, upcli, providers)
	srv := server.New(cfg, log, svc, counter, rdb)

	if err := srv.ListenAndServe(); err != nil {
		fmt.Println("server start failed:", err)
		os.Exit(1)
	}

	// 统计计数定期批量刷 Redis（对齐 PHP Task clearTable）
	go func() {
		t := time.NewTicker(time.Duration(cfg.Stats.FlushIntervalSec) * time.Second)
		defer t.Stop()
		for range t.C {
			srv.FlushStatsNow()
		}
	}()

	log.Info("main", "sms-api started")
	fmt.Println("sms-api started, ports:", cfg.Server.Ports)

	// 优雅退出
	quit := make(chan os.Signal, 2)
	signal.Notify(quit, syscall.SIGINT, syscall.SIGTERM)
	<-quit
	log.Info("main", "shutting down...")
	srv.FlushStatsNow()
	srv.Shutdown()
}
