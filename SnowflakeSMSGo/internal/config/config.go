package config

import (
	"fmt"
	"os"
	"sync"

	"gopkg.in/yaml.v3"
)

type Config struct {
	App    AppConfig    `yaml:"app"`
	MySQL  MySQLConfig  `yaml:"mysql"`
	Redis  RedisConfig  `yaml:"redis"`
	HTTP   HTTPConfig   `yaml:"http"`
	Poller PollerConfig `yaml:"poller"`
	Expire ExpireConfig `yaml:"expire"`
	Source SourceConfig `yaml:"source"`
}

type AppConfig struct {
	Name   string `yaml:"name"`
	Env    string `yaml:"env"`
	Port   int    `yaml:"port"`
	JWTKey string `yaml:"jwt_key"`
	LogDir string `yaml:"log_dir"`
}

type MySQLConfig struct {
	Host            string `yaml:"host"`
	Port            int    `yaml:"port"`
	Database        string `yaml:"database"`
	Username        string `yaml:"username"`
	Password        string `yaml:"password"`
	Charset         string `yaml:"charset"`
	MaxOpenConns    int    `yaml:"max_open_conns"`
	MaxIdleConns    int    `yaml:"max_idle_conns"`
	ConnMaxLifetime int    `yaml:"conn_max_lifetime"`
	ConnMaxIdleTime int    `yaml:"conn_max_idle_time"`
	SlowThreshold   int    `yaml:"slow_threshold"`
}

type RedisConfig struct {
	Host         string `yaml:"host"`
	Port         int    `yaml:"port"`
	Password     string `yaml:"password"`
	DB           int    `yaml:"db"`
	PoolSize     int    `yaml:"pool_size"`
	MinIdleConns int    `yaml:"min_idle_conns"`
}

type HTTPConfig struct {
	Timeout             int `yaml:"timeout"`
	DialTimeout         int `yaml:"dial_timeout"`
	TLSTimeout          int `yaml:"tls_handshake_timeout"`
	MaxIdleConns        int `yaml:"max_idle_conns"`
	MaxIdleConnsPerHost int `yaml:"max_idle_conns_per_host"`
	MaxConnsPerHost     int `yaml:"max_conns_per_host"`
	IdleConnTimeout     int `yaml:"idle_conn_timeout"`
	DNSCacheTTL         int `yaml:"dns_cache_ttl"`
	DNSResolveTimeout   int `yaml:"dns_resolve_timeout"`
}

type PollerConfig struct {
	GlobalConcurrency    int `yaml:"global_concurrency"`
	PerSourceConcurrency int `yaml:"per_source_concurrency"`
	PeriodValid          int `yaml:"period_valid"`
	PeriodValidSourceOne int `yaml:"period_valid_source_one"`
	SchedulerRefresh     int `yaml:"scheduler_refresh_interval"`
	// 订单处理 worker 数：取码协程只负责请求资源方，取到码后进管道，
	// 由固定数量的 worker 消费执行 HandleOrder（事务+行锁），防止并发事务
	// 过多导致数据库连接耗尽 / 用户积分行锁互等（对齐原 PHP Channel 串行处理）
	OrderWorkers int `yaml:"order_workers"`
	// 取码窗口在 period_valid 基础上向后延长的秒数：订单到达 period_valid 后
	// 还要等过期任务（默认 60s 一轮）才真正置过期，延长窗口覆盖这段空窗期，
	// 避免空窗期内资源方来码永远丢失；0 时使用默认值 90
	FetchWindowExtra int `yaml:"fetch_window_extra"`
}

type ExpireConfig struct {
	OrderExpireSeconds int `yaml:"order_expire_seconds"`
}

type SourcePeriod struct {
	PeriodValid int `yaml:"period_valid"`
}
type SourceConfig struct {
	One   SourcePeriod `yaml:"one"`
	Two   SourcePeriod `yaml:"two"`
	Three SourcePeriod `yaml:"three"`
}

var (
	once sync.Once
	cfg  *Config
)

func Load(path string) *Config {
	once.Do(func() {
		data, err := os.ReadFile(path)
		if err != nil {
			panic(fmt.Sprintf("读取配置文件失败: %v", err))
		}
		cfg = &Config{}
		if err := yaml.Unmarshal(data, cfg); err != nil {
			panic(fmt.Sprintf("解析配置文件失败: %v", err))
		}
	})
	return cfg
}

func C() *Config {
	if cfg == nil {
		return Load("config/config.yaml")
	}
	return cfg
}

// DSN 返回 MySQL 连接串
func (m *MySQLConfig) DSN() string {
	return fmt.Sprintf("%s:%s@tcp(%s:%d)/%s?charset=%s&parseTime=True&loc=Local&timeout=5s&readTimeout=30s&writeTimeout=30s",
		m.Username, m.Password, m.Host, m.Port, m.Database, m.Charset)
}
