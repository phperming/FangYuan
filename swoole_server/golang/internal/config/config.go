package config

import (
	"fmt"
	"os"
	"time"

	"gopkg.in/yaml.v3"
)

type Config struct {
	Server   ServerConfig   `yaml:"server"`
	Redis    RedisConfig    `yaml:"redis"`
	MySQL    MySQLConfig    `yaml:"mysql"`
	Upstream UpstreamConfig `yaml:"upstream"`
	Stats    StatsConfig    `yaml:"stats"`
	Pool     PoolConfig     `yaml:"pool"`
	Log      LogConfig      `yaml:"log"`
	Auth     AuthConfig     `yaml:"auth"`
}

// ServerConfig 多端口监听；单进程即可承载高并发，多端口用于 LB/兼容性，
// 同端口多进程用 ReusePort=true 水平扩展（等价于原来多 httpServer 的效果，但更强）
type ServerConfig struct {
	Ports []int `yaml:"ports"`
	ReusePort       bool  `yaml:"reuse_port"`
	MaxConnsPerPort int   `yaml:"max_conns_per_port"`
	MaxConnsPerIP   int   `yaml:"max_conns_per_ip"` // 单IP并发连接上限，0=不限，fasthttp 对超限IP直接回 429
	PerIPQPS        int   `yaml:"per_ip_qps"`       // 单IP每秒请求上限，0=不限，本地秒级窗口零网络IO
	TrustProxy      bool  `yaml:"trust_proxy"`      // 前面挂可信 LB/Nginx 时置 true：从 X-Forwarded-For 第一个 IP 识别客户端
	ReadTimeout     int   `yaml:"read_timeout_ms"`
	WriteTimeout    int   `yaml:"write_timeout_ms"`
	IdleTimeout     int   `yaml:"idle_timeout_ms"`
}

type RedisConfig struct {
	Addrs       []string `yaml:"addrs"`
	Password    string   `yaml:"password"`
	DB          int      `yaml:"db"`
	PoolSize    int      `yaml:"pool_size"`
	MinIdle     int      `yaml:"min_idle_conns"`
	DialTimeout int      `yaml:"dial_timeout_ms"`
	ReadTimeout int      `yaml:"read_timeout_ms"`
}

type MySQLConfig struct {
	Addr            string `yaml:"addr"`
	User            string `yaml:"user"`
	Password        string `yaml:"password"`
	Database        string `yaml:"database"`
	MaxOpenConns    int    `yaml:"max_open_conns"`
	MaxIdleConns    int    `yaml:"max_idle_conns"`
	ConnMaxLifetime int    `yaml:"conn_max_lifetime_sec"`
}

type UpstreamConfig struct {
	DialTimeoutMs int `yaml:"dial_timeout_ms"`
	DNScacheTTL   int `yaml:"dns_cache_ttl_sec"`
	MaxConns      int `yaml:"max_conns_per_host"`
	MaxInflight   int `yaml:"max_inflight_per_source"`
}

type StatsConfig struct {
	FlushIntervalSec int `yaml:"flush_interval_sec"`
	BatchSize        int `yaml:"batch_size"`
}

// PoolConfig 提前拿号逻辑
type PoolConfig struct {
	SourceOneValidSec int `yaml:"source_one_valid_sec"` // 资源方一验证码有效期 300
	SourceTwoValidSec int `yaml:"source_two_valid_sec"` // 资源方二/五/六 360
}

type LogConfig struct {
	Dir           string `yaml:"dir"`
	AsyncChanSize int    `yaml:"async_chan_size"`
}

// AuthConfig 鉴权失败熔断限速：防在线爆破 apiKey / 遍历 clientId
type AuthConfig struct {
	FailLimitPerMin int `yaml:"fail_limit_per_min"` // 同一 IP/clientId 每分钟鉴权失败上限，超限触发熔断
	FailBlockMin    int `yaml:"fail_block_min"`     // 熔断时长（分钟），攻击持续尝试自动续期
}

func Load(path string) (*Config, error) {
	data, err := os.ReadFile(path)
	if err != nil {
		return nil, err
	}
	var c Config
	if err := yaml.Unmarshal(data, &c); err != nil {
		return nil, err
	}
	c.setDefaults()
	return &c, nil
}

func (c *Config) setDefaults() {
	if len(c.Server.Ports) == 0 {
		c.Server.Ports = []int{8818, 8858, 8868}
	}
	if c.Server.MaxConnsPerPort <= 0 {
		c.Server.MaxConnsPerPort = 512000
	}
	if c.Redis.PoolSize <= 0 {
		c.Redis.PoolSize = 200
	}
	if c.Redis.DialTimeout <= 0 {
		c.Redis.DialTimeout = 500
	}
	if c.Redis.ReadTimeout <= 0 {
		c.Redis.ReadTimeout = 1500
	}
	if c.MySQL.MaxOpenConns <= 0 {
		c.MySQL.MaxOpenConns = 100
	}
	if c.MySQL.MaxIdleConns <= 0 {
		c.MySQL.MaxIdleConns = 50
	}
	if c.MySQL.ConnMaxLifetime <= 0 {
		c.MySQL.ConnMaxLifetime = 300
	}
	if c.Upstream.DialTimeoutMs <= 0 {
		c.Upstream.DialTimeoutMs = 3000
	}
	if c.Upstream.DNScacheTTL <= 0 {
		c.Upstream.DNScacheTTL = 300
	}
	if c.Upstream.MaxConns <= 0 {
		c.Upstream.MaxConns = 1024
	}
	if c.Upstream.MaxInflight <= 0 {
		c.Upstream.MaxInflight = 2000
	}
	if c.Stats.FlushIntervalSec <= 0 {
		c.Stats.FlushIntervalSec = 60
	}
	if c.Stats.BatchSize <= 0 {
		c.Stats.BatchSize = 1000
	}
	if c.Pool.SourceOneValidSec <= 0 {
		c.Pool.SourceOneValidSec = 300
	}
	if c.Pool.SourceTwoValidSec <= 0 {
		c.Pool.SourceTwoValidSec = 360
	}
	if c.Log.Dir == "" {
		c.Log.Dir = "./log"
	}
	if c.Log.AsyncChanSize <= 0 {
		c.Log.AsyncChanSize = 8192
	}
	if c.Auth.FailLimitPerMin <= 0 {
		c.Auth.FailLimitPerMin = 20
	}
	if c.Auth.FailBlockMin <= 0 {
		c.Auth.FailBlockMin = 10
	}
}

func (c *Config) MySQLDSN() string {
	return fmt.Sprintf("%s:%s@tcp(%s)/%s?charset=utf8mb4&parseTime=false&timeout=3s&readTimeout=30s&writeTimeout=30s&interpolateParams=true",
		c.MySQL.User, c.MySQL.Password, c.MySQL.Addr, c.MySQL.Database)
}

func (c *Config) DialTimeout() time.Duration {
	return time.Duration(c.Upstream.DialTimeoutMs) * time.Millisecond
}

// AuthBlockFor 鉴权失败熔断时长
func (c *Config) AuthBlockFor() time.Duration {
	return time.Duration(c.Auth.FailBlockMin) * time.Minute
}
