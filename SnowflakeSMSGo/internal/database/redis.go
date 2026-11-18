package database

import (
	"context"
	"strings"
	"sync"

	"github.com/redis/go-redis/v9"

	"snowflake-sms/internal/config"
)

var (
	redisClient *redis.Client
	redisOnce   sync.Once
)

// R 返回全局 redis 客户端
func R() *redis.Client {
	redisOnce.Do(func() {
		c := config.C().Redis
		redisClient = redis.NewClient(&redis.Options{
			Addr:         joinAddr(c.Host, c.Port),
			Password:     c.Password,
			DB:           c.DB,
			PoolSize:     c.PoolSize,
			MinIdleConns: c.MinIdleConns,
		})
	})
	return redisClient
}

func joinAddr(host string, port int) string {
	if port == 0 {
		return host
	}
	return host + ":" + itoa(port)
}

func itoa(i int) string {
	if i == 0 {
		return "0"
	}
	neg := i < 0
	if neg {
		i = -i
	}
	var b [20]byte
	p := len(b)
	for i > 0 {
		p--
		b[p] = byte('0' + i%10)
		i /= 10
	}
	if neg {
		p--
		b[p] = '-'
	}
	return string(b[p:])
}

// RedisKeyMap redis 键模板，对齐原 PHP config/config.php redis_kmap
var RedisKeyMap = map[string]string{
	"channel_config_key":         "sms:channel_config",
	"channel_map_key":            "sms:channel_map:[CHANNEL_ID]",
	"user_key":                   "sms:user:[USER_ID]",
	"user_products_price_key":    "sms:user_products_price:[USER_ID]",
	"user_products_key":          "sms:user_products:[USER_ID]:[PRODUCT_ID]",
	"country_key":                "sms:country",
	"user_order_key":             "sms:user_order:[TASK_ID]",
	"user_channel_count_key":     "sms:user_channel_count:[USER_ID]",
	"user_call_order_count_key":  "sms:user_call_order_count:[USER_ID]:[PRODUCT_ID]",
	"phone_pool_key":             "sms:phone_pool:[PRODUCT_ID]:[CHANNEL_ID]",
	"phone_success_key":          "sms:phone_success:[PRODUCT_ID]:[CHANNEL_ID]",
	"user_integral_key":          "sms:user_integral:[USER_ID]",
	"user_freezing_integral_key": "sms:user_freezing_integral:[USER_ID]",
	"user_request_num_key":       "sms:user_request_num:[PERIOD]:[USER_ID]:[PRODUCT_ID]:[CHANNEL_ID]:[COUNTRY_CODE]",
	"user_request_error_num_key": "sms:user_request_error_num:[PERIOD]:[USER_ID]:[PRODUCT_ID]:[CHANNEL_ID]:[COUNTRY_CODE]",
	"crontab_timeout_num_key":    "sms:crontab_timeout_num:[DATE]",
	"channel_hash_key":           "channel_hash",
	"thread_hash_key":            "thread_hash",
	"country_hash_key":           "country_hash_[MACHINE_ID]",
	"before_channel_config_key":  "before_channel_config",
	"country_thread_key":         "country_thread",
	"country_machine_key":        "country_[MACHINE_ID]_[SOURCE_TYPE]",
	"alive_key":                  "alive_[MACHINE_ID]",
	"pool_switch_key":            "sms_ws_switch",
	"alive_phone_key":            "alive_phone_[MACHINE_ID]",
	"country_aa_limit_key":       "country_AA_limit",
	"country_other_limit_key":    "country_OTHER_limit",
	"user_product_limit_key":     "sms:product_limit:[USER_ID]:[PRODUCT_ID]:[DATE]",
	"channel_product_limit_key":  "sms:channel_limit:[CHANNEL_ID]:[PRODUCT_ID]:[DATE]",
	"user_limit_num_key":         "sms:user_limit_num:[USER_ID]",
	"white_user_key":             "sms_ws_white_user",
	"unofficial_pool_key":        "sms:unofficial_pool:[COUNTRY_CODE]",
}

// K 生成 redis 键，对齐原 PHP redis_kmap()
func K(name string, param map[string]string) string {
	tpl, ok := RedisKeyMap[name]
	if !ok {
		return ""
	}
	for k, v := range param {
		tpl = strings.ReplaceAll(tpl, k, v)
	}
	return tpl
}

// Ctx 便捷返回 context
func Ctx() context.Context {
	return context.Background()
}
