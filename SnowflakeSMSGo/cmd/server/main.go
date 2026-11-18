package main

import (
	"context"
	"flag"
	"fmt"
	"net/http"
	"os"
	"os/signal"
	"syscall"
	"time"

	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/api/router"
	"snowflake-sms/internal/config"
	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	_ "snowflake-sms/internal/service/cronjob" // 注册定时脚本（cron 类型任务）
	"snowflake-sms/internal/service/poller"
)

func main() {
	cfgPath := flag.String("c", "config/config.yaml", "配置文件路径")
	flag.Parse()
	cfg := config.Load(*cfgPath)

	// 日志
	core.InitLogger(cfg.App.LogDir)

	// 数据库 / Redis（初始化即校验连通性）
	database.DB()
	database.R()
	core.Log("main", "MySQL/Redis 连接就绪")

	// 验证码轮询引擎（协程方式替代原 Swoole + 10 秒定时任务）
	ctx, cancel := context.WithCancel(context.Background())
	defer cancel()
	go poller.E().Start(ctx)

	// Gin
	if cfg.App.Env == "prod" {
		gin.SetMode(gin.ReleaseMode)
	}
	r := gin.New()
	r.Use(gin.Recovery())
	r.Use(accessLog())
	router.Register(r)

	srv := &http.Server{
		Addr:         fmt.Sprintf(":%d", cfg.App.Port),
		Handler:      r,
		ReadTimeout:  15 * time.Second,
		WriteTimeout: 30 * time.Second,
	}

	go func() {
		core.Logf("main", "HTTP 服务启动，端口 %d", cfg.App.Port)
		if err := srv.ListenAndServe(); err != nil && err != http.ErrServerClosed {
			core.Logf("main", "HTTP 服务异常退出: %v", err)
			os.Exit(1)
		}
	}()

	// 优雅退出
	quit := make(chan os.Signal, 1)
	signal.Notify(quit, syscall.SIGINT, syscall.SIGTERM)
	<-quit
	core.Log("main", "收到退出信号，正在优雅关闭...")
	cancel()
	shutdownCtx, shutdownCancel := context.WithTimeout(context.Background(), 10*time.Second)
	defer shutdownCancel()
	_ = srv.Shutdown(shutdownCtx)
	core.Log("main", "服务已退出")
}

// accessLog 简易访问日志
func accessLog() gin.HandlerFunc {
	return gin.LoggerWithFormatter(func(p gin.LogFormatterParams) string {
		return fmt.Sprintf("[GIN] %s | %d | %s %s %s\n",
			p.TimeStamp.Format("2006-01-02 15:04:05"),
			p.StatusCode,
			p.Method,
			p.Path,
			p.Latency,
		)
	})
}
