package service

import (
	"context"

	"sms-api/internal/cache"
	"sms-api/internal/config"
	"sms-api/internal/limiter"
	"sms-api/internal/logger"
	"sms-api/internal/stats"
	"sms-api/internal/store"
	"sms-api/internal/upstream"
)

// Service 业务核心：聚合存储、缓存、资源方、限流、统计
type Service struct {
	cfg       *config.Config
	log       *logger.Logger
	rdb       *store.Redis
	db        *store.MySQL
	local     *cache.Local
	counter   *stats.Counter
	limiter   *limiter.PerUser
	upstream  *upstream.Client
	providers map[int]upstream.Provider
}

func New(
	cfg *config.Config,
	log *logger.Logger,
	rdb *store.Redis,
	db *store.MySQL,
	local *cache.Local,
	counter *stats.Counter,
	lm *limiter.PerUser,
	up *upstream.Client,
	providers map[int]upstream.Provider,
) *Service {
	return &Service{
		cfg:       cfg,
		log:       log,
		rdb:       rdb,
		db:        db,
		local:     local,
		counter:   counter,
		limiter:   lm,
		upstream:  up,
		providers: providers,
	}
}

// TTL：对齐 PHP Swoole\Table 缓存时效
const (
	ttlUserKey      = 120   // 用户信息
	ttlUserProducts = 120   // 用户产品价格
	ttlChannelMap   = 180   // 渠道配置
	ttlPoolSwitch   = 300   // 号码池开关
	orderRedisTTL   = 21600 // 订单缓存 6h
)

func (s *Service) Provider(st int) upstream.Provider { return s.providers[st] }

var ctxBg = context.Background()
