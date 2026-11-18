package ordersvc

import (
	"context"
	"encoding/json"
	"strconv"
	"strings"
	"time"

	"gorm.io/gorm"

	"snowflake-sms/internal/database"
	"snowflake-sms/internal/model"
)

// ---- Redis 缓存读写（对齐原 BaseService 中 redis 相关方法） ----

// SyncRedisChannelConfig 全部启用渠道同步 redis
func SyncRedisChannelConfig() error {
	var channels []model.ChannelConfig
	if err := database.DB().Where("status = 1").Find(&channels).Error; err != nil {
		return err
	}
	m := make(map[int]model.ChannelConfig, len(channels))
	for _, c := range channels {
		m[c.ID] = c
	}
	bs, _ := json.Marshal(m)
	return database.R().Set(context.Background(), database.K("channel_config_key", nil), bs, 0).Err()
}

// SyncRedisChannelConfigByChannelID 单个渠道映射同步 sms:channel_map:{id}（对齐 PHP syncRedisChannelConfigByChannelId）
// sms-api 取号/取码/取码日志开关读的都是这个键（本地缓存 -> redis -> DB 反写，redis 键永不过期），
// 后台改渠道后必须同步它，否则 sms-api 会一直用旧值：
// 禁用渠道仍 status=1 继续取号、is_fetch_log 改了不生效
func SyncRedisChannelConfigByChannelID(channelID int) error {
	var data struct {
		Name       string `gorm:"column:name"`
		Channel    string `gorm:"column:channel"`
		Secretkey  string `gorm:"column:secretkey"`
		Status     int    `gorm:"column:status"`
		SourceType int    `gorm:"column:source_type"`
		LimitPids  string `gorm:"column:limit_pids"`
		CurlIP     string `gorm:"column:curl_ip"`
		Cp         string `gorm:"column:cp"`
		Chn        string `gorm:"column:chn"`
		ReqRate    int    `gorm:"column:req_rate"`
		IsFetchLog int    `gorm:"column:is_fetch_log"`
	}
	if err := database.DB().Table("channel_config").
		Select("name, channel, secretkey, status, source_type, limit_pids, curl_ip, cp, chn, req_rate, is_fetch_log").
		Where("id = ?", channelID).Scan(&data).Error; err != nil {
		return err
	}
	var pids []int
	database.DB().Table("channel_config_limit").Select("product_id").
		Where("channel_id = ? AND status = 1", channelID).Scan(&pids)
	strPids := make([]string, len(pids))
	for i, p := range pids {
		strPids[i] = strconv.Itoa(p)
	}
	m := map[string]interface{}{
		"name": data.Name, "channel": data.Channel, "secretkey": data.Secretkey,
		"status": data.Status, "source_type": data.SourceType, "limit_pids": data.LimitPids,
		"curl_ip": data.CurlIP, "cp": data.Cp, "chn": data.Chn, "req_rate": data.ReqRate,
		"is_fetch_log": data.IsFetchLog,
		"config_pids":  strings.Join(strPids, ","),
	}
	bs, _ := json.Marshal(m)
	key := database.K("channel_map_key", map[string]string{"[CHANNEL_ID]": strconv.Itoa(channelID)})
	return database.R().Set(context.Background(), key, bs, 0).Err()
}

// GetRedisChannelConfig 获取 redis 渠道配置，未命中回源数据库并回写
func GetRedisChannelConfig() map[int]model.ChannelConfig {
	rdb := database.R()
	ctx := context.Background()
	val, err := rdb.Get(ctx, database.K("channel_config_key", nil)).Result()
	if err == nil && val != "" {
		var m map[int]model.ChannelConfig
		if json.Unmarshal([]byte(val), &m) == nil && m != nil {
			return m
		}
	}
	// 回源
	var channels []model.ChannelConfig
	if err := database.DB().Where("status = 1").Find(&channels).Error; err != nil {
		return map[int]model.ChannelConfig{}
	}
	m := make(map[int]model.ChannelConfig, len(channels))
	for _, c := range channels {
		m[c.ID] = c
	}
	bs, _ := json.Marshal(m)
	rdb.Set(ctx, database.K("channel_config_key", nil), bs, 0)
	return m
}

// SyncRedisOrder 订单同步 redis，12小时过期
func SyncRedisOrder(order *model.Order) {
	bs, _ := json.Marshal(order)
	key := database.K("user_order_key", map[string]string{"[TASK_ID]": order.TaskID})
	database.R().Set(context.Background(), key, bs, 12*time.Hour)
}

// GetRedisOrder 获取 redis 订单，未命中查库（当月+上月）
func GetRedisOrder(taskID string) *model.Order {
	ctx := context.Background()
	key := database.K("user_order_key", map[string]string{"[TASK_ID]": taskID})
	val, err := database.R().Get(ctx, key).Result()
	if err == nil && val != "" {
		var o model.Order
		if json.Unmarshal([]byte(val), &o) == nil {
			return &o
		}
	}
	// 查库
	table := "order_" + time.Now().Format("200601")
	var o model.Order
	err = database.DB().Table(table).Where("task_id = ?", taskID).First(&o).Error
	if err != nil {
		lastTable := "order_" + time.Now().AddDate(0, -1, 0).Format("200601")
		if err2 := database.DB().Table(lastTable).Where("task_id = ?", taskID).First(&o).Error; err2 != nil {
			return nil
		}
	}
	return &o
}

// GetRedisUserIntegral 取 redis 用户积分/冻结积分
func GetRedisUserIntegral(userID int) (integral, freezing int64) {
	ctx := context.Background()
	iKey := database.K("user_integral_key", map[string]string{"[USER_ID]": strconv.Itoa(userID)})
	fKey := database.K("user_freezing_integral_key", map[string]string{"[USER_ID]": strconv.Itoa(userID)})
	i, _ := database.R().Get(ctx, iKey).Int64()
	f, _ := database.R().Get(ctx, fKey).Int64()
	return i, f
}

// GetRedisUserFreezingIntegral 取 redis 冻结积分
func GetRedisUserFreezingIntegral(userID int) int64 {
	key := database.K("user_freezing_integral_key", map[string]string{"[USER_ID]": strconv.Itoa(userID)})
	v, _ := database.R().Get(context.Background(), key).Int64()
	return v
}

// SyncRedisUserIntegral 同步用户积分数到 redis
func SyncRedisUserIntegral(userID int, integral int64) {
	key := database.K("user_integral_key", map[string]string{"[USER_ID]": strconv.Itoa(userID)})
	database.R().Set(context.Background(), key, integral, 0)
}

// SyncRedisUserFreezingIntegral 同步用户冻结积分数到 redis
func SyncRedisUserFreezingIntegral(userID int, freezing int64) {
	key := database.K("user_freezing_integral_key", map[string]string{"[USER_ID]": strconv.Itoa(userID)})
	database.R().Set(context.Background(), key, freezing, 0)
}

// DecrRedisUserFreezingIntegral 冻结积分减少
func DecrRedisUserFreezingIntegral(userID int, delta int64) {
	key := database.K("user_freezing_integral_key", map[string]string{"[USER_ID]": strconv.Itoa(userID)})
	database.R().DecrBy(context.Background(), key, delta)
}

// DbFreezingIntegral 从 order_before 统计用户冻结积分（事务内）
func DbFreezingIntegral(tx *gorm.DB, userID int) int64 {
	var sum int64
	tx.Table("order_before").Select("COALESCE(SUM(freezing_integral),0)").
		Where("user_id = ? AND status = 0", userID).Scan(&sum)
	return sum
}
