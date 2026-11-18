package cronjob

import (
	"context"
	"encoding/json"
	"fmt"
	"sort"
	"strconv"
	"strings"
	"time"

	"snowflake-sms/internal/database"
)

// ---------------------------------------------------------------------------
// 用户消费统计（对齐 PHP UserConsumeStatService + crontab userConsumeStat）
// ---------------------------------------------------------------------------

func userConsumeStat(ctx context.Context) (foundNum, successNum, failNum int, errMsg string) {
	nowSH := time.Now().In(shanghai)
	yesterday := nowSH.AddDate(0, 0, -1)
	begin := time.Date(yesterday.Year(), yesterday.Month(), yesterday.Day(), 0, 0, 0, 0, shanghai).Unix()
	end := begin + 86400 - 1
	period := time.Unix(begin, 0).In(shanghai).Format("2006-01-02")

	// 期初/期末：每个用户 order_time 边界前的最后一条 recharge 记录
	lastRecharge := func(cond string, ts int64) map[int]int64 {
		out := map[int]int64{}
		sql := fmt.Sprintf(`SELECT r.user_id, r.after_integral FROM
			(SELECT SUBSTRING_INDEX(GROUP_CONCAT(id ORDER BY id DESC), ',', 1) AS minid
			 FROM user_recharge WHERE order_time %s ? GROUP BY user_id) t
			LEFT JOIN user_recharge r ON r.id = t.minid`, cond)
		var rows []struct {
			UserID        int   `gorm:"column:user_id"`
			AfterIntegral int64 `gorm:"column:after_integral"`
		}
		if err := database.DB().Raw(sql, ts).Scan(&rows).Error; err == nil {
			for _, r := range rows {
				out[r.UserID] = r.AfterIntegral
			}
		}
		return out
	}
	minMap := lastRecharge("<", begin)
	maxMap := lastRecharge("<=", end)

	// 当天消费（type 2退还/3支出，支出为负，取绝对值）
	consumeMap := map[int]int64{}
	{
		var rows []struct {
			UserID int   `gorm:"column:user_id"`
			Total  int64 `gorm:"column:total_integral"`
		}
		database.DB().Table("user_recharge").
			Select("user_id, SUM(integral) AS total_integral").
			Where("order_time >= ? AND order_time <= ? AND type IN ?", begin, end, []int{2, 3}).
			Group("user_id").Scan(&rows)
		for _, r := range rows {
			if r.Total < 0 {
				r.Total = -r.Total
			}
			consumeMap[r.UserID] = r.Total
		}
	}

	// 全量用户，逐用户 upsert
	var userIDs []int
	database.DB().Table("user").Select("id").Scan(&userIDs)
	now := time.Now().Unix()
	for _, uid := range userIDs {
		param := map[string]interface{}{
			"before_integral": minMap[uid],
			"total_integral":  consumeMap[uid],
			"after_integral":  maxMap[uid],
			"update_time":     now,
		}
		where := map[string]interface{}{"period": period, "user_id": uid}
		var existID int64
		database.DB().Table("user_consume_stat").Select("id").Where(where).Scan(&existID)
		var err error
		if existID > 0 {
			err = database.DB().Table("user_consume_stat").Where(where).Updates(param).Error
		} else {
			param["period"] = period
			param["user_id"] = uid
			param["create_time"] = now
			err = database.DB().Table("user_consume_stat").Create(param).Error
		}
		if err != nil {
			failNum++
			continue
		}
		successNum++
	}
	foundNum = len(userIDs)
	return foundNum, successNum, failNum, ""
}

// ---------------------------------------------------------------------------
// 清理 order_before（对齐 PHP DeleteOrderBeforeService）
// 保留 15 天：删除 create_time <= now-15天 且 status>0（进行中(status=0)不删）
// ---------------------------------------------------------------------------

func deleteOrderBefore(ctx context.Context) (int, int, int, string) {
	end := time.Now().Unix() - 15*86400
	res := database.DB().Table("order_before").
		Where("create_time <= ? AND status > 0", end).Delete(nil)
	if res.Error != nil {
		return 0, 0, 0, "清理失败: " + res.Error.Error()
	}
	return int(res.RowsAffected), int(res.RowsAffected), 0, ""
}

// ---------------------------------------------------------------------------
// 用户项目次数补充（对齐 PHP UpdateProductLimitService，每分钟）
// 每分钟可加数量 = max_limit/1440（截断2位小数），INCRBYFLOAT 累加，首次设置 TTL
// ---------------------------------------------------------------------------

func updateProductLimit(ctx context.Context) (foundNum, successNum, failNum int, errMsg string) {
	var rows []struct {
		UserID   int `gorm:"column:user_id"`
		Product  int `gorm:"column:product_id"`
		MaxLimit int `gorm:"column:max_limit"`
	}
	if err := database.DB().Table("user_products_price").
		Select("user_id, product_id, max_limit").
		Where("status = 1 AND max_limit > 0").Scan(&rows).Error; err != nil {
		return 0, 0, 0, "查询用户项目限制失败: " + err.Error()
	}
	if len(rows) == 0 {
		return 0, 0, 0, ""
	}
	rdb := database.R()
	date := time.Now().Format("20060102")
	for _, r := range rows {
		// bcdiv(max_limit, 1440, 2) 截断语义：整数放大100倍做除法
		hundredths := r.MaxLimit * 100 / 1440
		if hundredths <= 0 {
			continue
		}
		delta := float64(hundredths) / 100
		key := fmt.Sprintf("sms:product_limit:%d:%d:%s", r.UserID, r.Product, date)
		newVal, err := rdb.IncrByFloat(ctx, key, delta).Result()
		if err != nil {
			failNum++
			continue
		}
		if newVal == delta { // 首次创建
			rdb.Expire(ctx, key, 86700*time.Second)
		}
		successNum++
	}
	foundNum = len(rows)
	return foundNum, successNum, failNum, ""
}

// ---------------------------------------------------------------------------
// 渠道项目限制检查（对齐 PHP CheckChannelLimitService，每分钟）
// 按当日 redis 计数判断渠道产品是否超限，变化时更新 channel_config.limit_pids 并同步渠道映射
// ---------------------------------------------------------------------------

func checkChannelLimit(ctx context.Context) (foundNum, successNum, failNum int, errMsg string) {
	type limitRow struct {
		ChannelID    int `gorm:"column:channel_id"`
		ProductID    int `gorm:"column:product_id"`
		ChannelLimit int `gorm:"column:channel_limit"`
	}
	var configLimits []limitRow
	database.DB().Table("channel_config_limit").
		Select("channel_id, product_id, channel_limit").
		Where("status = 1 AND channel_limit > 0").Scan(&configLimits)

	var limitData []struct {
		ID        int    `gorm:"column:id"`
		LimitPids string `gorm:"column:limit_pids"`
	}
	database.DB().Table("channel_config").
		Select("id, limit_pids").Where("limit_pids <> ''").Scan(&limitData)

	// existConfigList: cid_pid -> limit；data: cid -> pid 集合
	existConfigList := map[string]int{}
	dataMap := map[int]map[int]bool{}
	for _, item := range configLimits {
		existConfigList[fmt.Sprintf("%d_%d", item.ChannelID, item.ProductID)] = item.ChannelLimit
		if dataMap[item.ChannelID] == nil {
			dataMap[item.ChannelID] = map[int]bool{}
		}
		dataMap[item.ChannelID][item.ProductID] = true
	}
	for _, d := range limitData {
		for _, pidStr := range strings.Split(d.LimitPids, ",") {
			pid, err := strconv.Atoi(strings.TrimSpace(pidStr))
			if err != nil {
				continue
			}
			if dataMap[d.ID] == nil {
				dataMap[d.ID] = map[int]bool{}
			}
			dataMap[d.ID][pid] = true
		}
	}
	if len(dataMap) == 0 {
		return 0, 0, 0, ""
	}

	// 全量渠道映射
	oldChannel := map[int]struct {
		SourceType int    `gorm:"column:source_type"`
		LimitPids  string `gorm:"column:limit_pids"`
	}{}
	{
		var rows []struct {
			ID         int    `gorm:"column:id"`
			SourceType int    `gorm:"column:source_type"`
			LimitPids  string `gorm:"column:limit_pids"`
		}
		database.DB().Table("channel_config").Select("id, source_type, limit_pids").Scan(&rows)
		for _, r := range rows {
			oldChannel[r.ID] = struct {
				SourceType int    `gorm:"column:source_type"`
				LimitPids  string `gorm:"column:limit_pids"`
			}{r.SourceType, r.LimitPids}
		}
	}

	rdb := database.R()
	date := time.Now().Format("20060102")
	now := time.Now().Unix()
	for cid, pidSet := range dataMap {
		old := oldChannel[cid]
		var newPids []int
		for pid := range pidSet {
			limit, ok := existConfigList[fmt.Sprintf("%d_%d", cid, pid)]
			if !ok {
				continue // 配置已删，跳过
			}
			key := fmt.Sprintf("sms:channel_limit:%d:%d:%s", cid, pid, date)
			n, _ := rdb.Get(ctx, key).Int64()
			if n >= int64(limit) {
				newPids = append(newPids, pid)
			}
		}
		sort.Ints(newPids)
		strPids := make([]string, len(newPids))
		for i, p := range newPids {
			strPids[i] = strconv.Itoa(p)
		}
		newLimitPids := strings.Join(strPids, ",")
		foundNum++
		if newLimitPids == old.LimitPids {
			continue
		}
		if err := database.DB().Table("channel_config").Where("id = ?", cid).
			Updates(map[string]interface{}{"limit_pids": newLimitPids, "update_time": now}).Error; err != nil {
			failNum++
			continue
		}
		// 同步该渠道映射到 redis（对齐 BaseService::syncRedisChannelConfigByChannelId）
		syncChannelMap(cid)
		successNum++
	}
	return foundNum, successNum, failNum, ""
}

// syncChannelMap 单渠道映射同步：SET sms:channel_map:{cid} = JSON（对齐 PHP）
func syncChannelMap(cid int) {
	var data struct {
		Name       string `gorm:"column:name" json:"name"`
		Channel    string `gorm:"column:channel" json:"channel"`
		Secretkey  string `gorm:"column:secretkey" json:"secretkey"`
		Status     int    `gorm:"column:status" json:"status"`
		SourceType int    `gorm:"column:source_type" json:"source_type"`
		LimitPids  string `gorm:"column:limit_pids" json:"limit_pids"`
		CurlIP     string `gorm:"column:curl_ip" json:"curl_ip"`
		Cp         string `gorm:"column:cp" json:"cp"`
		Chn        string `gorm:"column:chn" json:"chn"`
		ReqRate    int    `gorm:"column:req_rate" json:"req_rate"`
		IsFetchLog int    `gorm:"column:is_fetch_log" json:"is_fetch_log"`
	}
	database.DB().Table("channel_config").
		Select("name, channel, secretkey, status, source_type, limit_pids, curl_ip, cp, chn, req_rate, is_fetch_log").
		Where("id = ?", cid).Scan(&data)
	var pids []int
	database.DB().Table("channel_config_limit").Select("product_id").
		Where("channel_id = ? AND status = 1", cid).Scan(&pids)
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
	database.R().Set(context.Background(), fmt.Sprintf("sms:channel_map:%d", cid), bs, 0)
}
