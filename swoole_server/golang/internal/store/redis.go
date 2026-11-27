package store

import (
	"context"
	"fmt"
	"strconv"
	"strings"
	"time"

	"github.com/redis/go-redis/v9"

	"sms-api/internal/stats"
)

// Redis key 模板（对齐 PHP config.php 的 redis_kmap）
func ChannelMapKey(id int) string { return fmt.Sprintf("sms:channel_map:%d", id) }
func UserKey(uid int64) string    { return fmt.Sprintf("sms:user:%d", uid) }
func UserProductsPriceKey(uid int64) string {
	return fmt.Sprintf("sms:user_products_price:%d", uid)
}
func UserProductsKey(uid int64, pid int) string {
	return fmt.Sprintf("sms:user_products:%d:%d", uid, pid)
}
func UserOrderKey(taskID string) string { return "sms:user_order:" + taskID }
func UserIntegralKey(uid int64) string  { return fmt.Sprintf("sms:user_integral:%d", uid) }
func UserFreezingIntegralKey(uid int64) string {
	return fmt.Sprintf("sms:user_freezing_integral:%d", uid)
}
func UserRequestNumKey(period string, uid int64, pid, ch int, country string) string {
	return fmt.Sprintf("sms:user_request_num:%s:%d:%d:%d:%s", period, uid, pid, ch, country)
}
func UserRequestErrorNumKey(period string, uid int64, pid, ch int, country string) string {
	return fmt.Sprintf("sms:user_request_error_num:%s:%d:%d:%d:%s", period, uid, pid, ch, country)
}
func VivPhonePoolKey(pid int, country string) string {
	return fmt.Sprintf("sms:viv_phone_pool:%d:%s", pid, country)
}
func PoolKey(country string, pid, sourceType int) string {
	return fmt.Sprintf("sms:pool:%s:%d:%d", country, pid, sourceType)
}
func PoolSwitchKey() string      { return "sms_ws_switch" }
func WhiteUserKey() string       { return "sms_ws_white_user" }
func CountryRandomKey() string   { return "sms:country_random_num" }
func CountryRandom12Key() string { return "sms:country_random_12_num" }
func UserProductLimitKey(uid int64, pid int, date string) string {
	return fmt.Sprintf("sms:product_limit:%d:%d:%s", uid, pid, date)
}
func ChannelProductLimitKey(ch, pid int, date string) string {
	return fmt.Sprintf("sms:channel_limit:%d:%d:%s", ch, pid, date)
}
func UserLimitNumKey(uid int64) string { return fmt.Sprintf("sms:user_limit_num:%d", uid) }

// DebugRespHeadersKey 响应头抓取窗口开关：键存在即开启（建议 EX 300，5 分钟自动过期），
// 开启期间命中 429/503/520 的资源方请求会把完整响应头写入 app_resp_headers.log
func DebugRespHeadersKey() string { return "sms:debug_resp_headers" }

// DebugReqHeadersKey 请求头抓取窗口开关：规则同响应头（EX 300，5 分钟自动过期），
// 开启期间命中 429/503/520 的资源方请求会把请求头写入 app_req_headers.log（鉴权类头的值脱敏）
func DebugReqHeadersKey() string { return "sms:debug_req_headers" }

// Redis 封装
type Redis struct {
	rdb redis.UniversalClient
}

func NewRedis(addrs []string, password string, db, poolSize, minIdle, dialMs, readMs int) *Redis {
	opt := &redis.UniversalOptions{
		Addrs:        addrs,
		Password:     password,
		DB:           db,
		PoolSize:     poolSize,
		MinIdleConns: minIdle,
		DialTimeout:  time.Duration(dialMs) * time.Millisecond,
		ReadTimeout:  time.Duration(readMs) * time.Millisecond,
		WriteTimeout: time.Duration(readMs) * time.Millisecond,
		PoolTimeout:  time.Duration(readMs) * time.Millisecond,
	}
	return &Redis{rdb: redis.NewUniversalClient(opt)}
}

func (r *Redis) Client() redis.UniversalClient { return r.rdb }

func (r *Redis) Close() error { return r.rdb.Close() }

func (r *Redis) Ping(ctx context.Context) error { return r.rdb.Ping(ctx).Err() }

// ---- 积分 Lua 原子操作：替代 PHP 的 SET NX 锁 + 先查后写 ----

// luaCheckFreeze 原子校验并冻结积分
// 返回：1=成功; -1014=integral<price(需标记用户); -2003=冻结后余额不足
// KEYS[1]=integral_key KEYS[2]=freezing_key ARGV[1]=price
const luaCheckFreeze = `
local integral = tonumber(redis.call('GET', KEYS[1]) or '0')
local freezing = tonumber(redis.call('GET', KEYS[2]) or '0')
local price = tonumber(ARGV[1])
if integral < price then return {-1014, integral, freezing} end
if integral - freezing - price < 0 then return {-2003, integral, freezing} end
redis.call('INCRBY', KEYS[2], price)
return {1, integral, freezing + price}
`

// CheckAndFreeze 校验余额充足并冻结 price 积分，返回 (code, integral, freezing)
func (r *Redis) CheckAndFreeze(ctx context.Context, uid int64, price int) (int, int, int, error) {
	res, err := r.rdb.Eval(ctx, luaCheckFreeze, []string{
		UserIntegralKey(uid), UserFreezingIntegralKey(uid),
	}, price).Result()
	if err != nil {
		return 0, 0, 0, err
	}
	arr, ok := res.([]any)
	if !ok || len(arr) != 3 {
		return 0, 0, 0, fmt.Errorf("luaCheckFreeze bad result %v", res)
	}
	code, _ := strconv.Atoi(fmt.Sprint(arr[0]))
	integral, _ := strconv.Atoi(fmt.Sprint(arr[1]))
	freezing, _ := strconv.Atoi(fmt.Sprint(arr[2]))
	return code, integral, freezing, nil
}

// luaCheckOnly 只校验不写入（is_mark 预检路径）
const luaCheckOnly = `
local integral = tonumber(redis.call('GET', KEYS[1]) or '0')
local freezing = tonumber(redis.call('GET', KEYS[2]) or '0')
local price = tonumber(ARGV[1])
if integral < price then return {-1014, integral, freezing} end
if integral - freezing - price < 0 then return {-2003, integral, freezing} end
return {1, integral, freezing}
`

func (r *Redis) CheckOnly(ctx context.Context, uid int64, price int) (int, int, int, error) {
	res, err := r.rdb.Eval(ctx, luaCheckOnly, []string{
		UserIntegralKey(uid), UserFreezingIntegralKey(uid),
	}, price).Result()
	if err != nil {
		return 0, 0, 0, err
	}
	arr := res.([]any)
	code, _ := strconv.Atoi(fmt.Sprint(arr[0]))
	integral, _ := strconv.Atoi(fmt.Sprint(arr[1]))
	freezing, _ := strconv.Atoi(fmt.Sprint(arr[2]))
	return code, integral, freezing, nil
}

func (r *Redis) GetIntegralPair(ctx context.Context, uid int64) (int, int, error) {
	res, err := r.rdb.MGet(ctx, UserIntegralKey(uid), UserFreezingIntegralKey(uid)).Result()
	if err != nil {
		return 0, 0, err
	}
	return anyToInt(res[0]), anyToInt(res[1]), nil
}

func (r *Redis) SetIntegral(ctx context.Context, uid int64, v int) error {
	return r.rdb.Set(ctx, UserIntegralKey(uid), v, 0).Err()
}

func (r *Redis) SetFreezing(ctx context.Context, uid int64, v int) error {
	return r.rdb.Set(ctx, UserFreezingIntegralKey(uid), v, 0).Err()
}

// IncrFreezing 冻结积分增减，返回最新值（PHP setRedisUserFreezingIntegral）
func (r *Redis) IncrFreezing(ctx context.Context, uid int64, delta int) (int, error) {
	v, err := r.rdb.IncrBy(ctx, UserFreezingIntegralKey(uid), int64(delta)).Result()
	return int(v), err
}

func anyToInt(v any) int {
	if v == nil {
		return 0
	}
	switch t := v.(type) {
	case int:
		return t
	case int64:
		return int(t)
	case string:
		n, _ := strconv.Atoi(t)
		return n
	}
	return 0
}

// SyncCounters 将进程内统计批量管道刷入 Redis（对齐 PHP clearTable 语义）
// 天级 key 48h 过期（首次添加时设置）；同时按 7 段 key 聚合出小时级计数
func (r *Redis) SyncCounters(ctx context.Context, batch []stats.KV, batchSize int) error {
	if batchSize <= 0 {
		batchSize = 1000
	}
	hourAgg := map[string]int64{}
	nowHour := time.Now().Format("2006010215")

	for i := 0; i < len(batch); i += batchSize {
		end := i + batchSize
		if end > len(batch) {
			end = len(batch)
		}
		chunk := batch[i:end]

		// 天级 key 聚合（同名 key 已在 Counter 内聚合成单条，这里直接刷）
		pipe := r.rdb.Pipeline()
		cmds := make([]*redis.IntCmd, 0, len(chunk))
		for _, kv := range chunk {
			cmds = append(cmds, pipe.IncrBy(ctx, kv.Key, kv.Delta))
		}
		if _, err := pipe.Exec(ctx); err != nil && err != redis.Nil {
			return err
		}

		// 首次添加的 key 设置 48h 过期
		pipe2 := r.rdb.Pipeline()
		setExpire := 0
		for j, kv := range chunk {
			if cmds[j].Val() == int64(kv.Delta) {
				pipe2.Expire(ctx, kv.Key, 48*time.Hour)
				setExpire++
			}
		}
		if setExpire > 0 {
			if _, err := pipe2.Exec(ctx); err != nil && err != redis.Nil {
				return err
			}
		}

		// 聚合小时级 key：sms:user_request_num:period:uid:pid:channel:country
		for _, kv := range chunk {
			parts := strings.Split(kv.Key, ":")
			if len(parts) != 7 {
				continue
			}
			var hk string
			if parts[1] == "user_request_num" {
				hk = fmt.Sprintf("sms:hour_request_num:%s:%s:%s", nowHour, parts[4], parts[5])
			} else {
				hk = fmt.Sprintf("sms:hour_request_error_num:%s:%s:%s", nowHour, parts[4], parts[5])
			}
			hourAgg[hk] += kv.Delta
		}
	}

	// 小时级批量刷
	for hk, delta := range hourAgg {
		pipe := r.rdb.Pipeline()
		c := pipe.IncrBy(ctx, hk, delta)
		pipe.Exec(ctx)
		if c.Val() == delta {
			r.rdb.Expire(ctx, hk, 48*time.Hour)
		}
	}
	return nil
}
