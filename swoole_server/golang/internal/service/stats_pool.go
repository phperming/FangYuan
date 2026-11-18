package service

import (
	"context"
	"fmt"
	"strings"
	"time"

	"sms-api/internal/store"
)

// IncrRequestNum 请求数统计（进程内原子加，后台批量刷 Redis）
func (s *Service) IncrRequestNum(uid int64, pid, channelID int, countryCode string) {
	if countryCode == "" {
		countryCode = "AA"
	}
	countryCode = strings.ToUpper(countryCode)
	s.counter.Incr(store.UserRequestNumKey(Day(), uid, pid, channelID, countryCode), 1)
}

// IncrErrorRequestNum 异常请求数统计
func (s *Service) IncrErrorRequestNum(uid int64, pid, channelID int, countryCode string) {
	if countryCode == "" {
		countryCode = "AA"
	}
	countryCode = strings.ToUpper(countryCode)
	s.counter.Incr(store.UserRequestErrorNumKey(Day(), uid, pid, channelID, countryCode), 1)
}

// SyncDelayed 同步每分钟拿号数量与延迟（提前拿号路径）
func (s *Service) SyncDelayed(ctx context.Context, delayed int64) {
	rdb := s.rdb.Client()
	m := Minute()
	numKey := fmt.Sprintf("sms:delayed_num:%s", m)
	timeKey := fmt.Sprintf("sms:delayed_time:%s", m)
	if n, _ := rdb.IncrBy(ctx, numKey, 1).Result(); n == 1 {
		rdb.Expire(ctx, numKey, 180*time.Second)
	}
	if n, _ := rdb.IncrBy(ctx, timeKey, delayed).Result(); n == delayed {
		rdb.Expire(ctx, timeKey, 180*time.Second)
	}
}

// 号码池：提前拿号逻辑（list 操作与 PHP 对齐）

type PoolData struct {
	TaskID    string `json:"task_id"`
	Phone     string `json:"phone"`
	ChannelID int    `json:"channel_id"`
	Time      int64  `json:"time"`
	IsLimit   int    `json:"isLimit"`
}

// GetPoolData 从提前拿号池取一条
func (s *Service) GetPoolData(ctx context.Context, countryCode string, sourceType, pid int) (*PoolData, error) {
	searchPid := 2
	if pid == 132 || pid == 1861 {
		searchPid = 132
	}
	val, err := s.rdb.Client().RPop(ctx, store.PoolKey(countryCode, searchPid, sourceType)).Result()
	if err != nil || val == "" {
		return nil, nil
	}
	m, err := looseJSON([]byte(val))
	if err != nil {
		return nil, nil
	}
	p := &PoolData{}
	p.TaskID = toStr(m["task_id"])
	p.Phone = toStr(m["phone"])
	p.ChannelID = toInt(m["channel_id"], 0)
	p.Time = int64(toInt(m["time"], 0))
	p.IsLimit = toInt(m["isLimit"], 0)
	return p, nil
}

// PushPoolData 放回提前拿号池
func (s *Service) PushPoolData(ctx context.Context, p *PoolData, countryCode string, sourceType, pid int, checkLen bool) bool {
	searchPid := 2
	if pid == 132 || pid == 1861 {
		searchPid = 132
	}
	key := store.PoolKey(countryCode, searchPid, sourceType)
	rdb := s.rdb.Client()
	if checkLen {
		if n, _ := rdb.LLen(ctx, key).Result(); n >= 10 {
			return false
		}
	}
	if err := rdb.LPush(ctx, key, marshalLoose(p)).Err(); err != nil {
		return false
	}
	return true
}

// GetPoolSwitch 号码池开关（本地缓存 5min）
func (s *Service) GetPoolSwitch(ctx context.Context) string {
	key := store.PoolSwitchKey()
	if v, ok := s.local.Get(key); ok {
		if str, ok2 := v.(string); ok2 {
			return str
		}
	}
	val, _ := s.rdb.Client().Get(ctx, key).Result()
	s.local.Set(key, val, ttlPoolSwitch*time.Second)
	return val
}

// GetWhiteUser 白名单
func (s *Service) GetWhiteUser(ctx context.Context) string {
	val, _ := s.rdb.Client().Get(ctx, store.WhiteUserKey()).Result()
	return val
}

// GetPoolRandomCountry 不传国家时轮询一个国家（Redis 原子自旋，对齐 PHP）
func (s *Service) GetPoolRandomCountry(ctx context.Context, sourceType int) string {
	var countries []string
	var key string
	if sourceType == 12 {
		countries = beforePoolCountry12
		key = store.CountryRandom12Key()
	} else {
		countries = beforePoolCountry
		key = store.CountryRandomKey()
	}
	rdb := s.rdb.Client()
	n, _ := rdb.IncrBy(ctx, key, 1).Result()
	if n >= 100000000 {
		rdb.Set(ctx, key, 0, 0)
	}
	if len(countries) == 0 {
		return ""
	}
	return countries[n%int64(len(countries))]
}

// ---- 提前拿号用户限速（10次/秒，本地限流器替代 Redis 计数）----

// BeforeAllow 当前秒是否允许再拿号
func (s *Service) BeforeAllow(uid int64) bool {
	return s.limiter.Allow(uint64(uid))
}

// ---- 项目数量限制 ----

func (s *Service) GetProductLimit(ctx context.Context, uid int64, pid int) int {
	v, _ := s.rdb.Client().Get(ctx, store.UserProductLimitKey(uid, pid, Day())).Result()
	return toInt(v, 0)
}

func (s *Service) DecrProductLimit(ctx context.Context, uid int64, pid int) {
	s.rdb.Client().Decr(ctx, store.UserProductLimitKey(uid, pid, Day()))
}

func (s *Service) IncrChannelLimit(ctx context.Context, channelID, pid int) {
	rdb := s.rdb.Client()
	key := store.ChannelProductLimitKey(channelID, pid, Day())
	if n, _ := rdb.IncrBy(ctx, key, 1).Result(); n == 1 {
		rdb.Expire(ctx, key, 86700*time.Second)
	}
}
