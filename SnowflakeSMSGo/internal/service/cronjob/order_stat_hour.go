package cronjob

import (
	"context"
	"fmt"
	"strings"
	"time"

	"snowflake-sms/internal/database"
)

// ---------------------------------------------------------------------------
// 小时订单统计（对齐 PHP OrderStatHourService + crontab orderStatHour，每小时一次）
// 统计上一小时：redis 小时请求计数 + order 分表订单数，upsert 到 order_stat_hour
// ---------------------------------------------------------------------------

func orderStatHour(ctx context.Context) (foundNum, successNum, failNum int, errMsg string) {
	prev := time.Now().Add(-time.Hour)
	begin := time.Date(prev.Year(), prev.Month(), prev.Day(), prev.Hour(), 0, 0, 0, prev.Location()).Unix()
	end := time.Date(prev.Year(), prev.Month(), prev.Day(), prev.Hour(), 59, 59, 0, prev.Location()).Unix()
	period := time.Unix(begin, 0).Format("2006010215")
	day := time.Unix(begin, 0).Format("20060102")
	orderTable := "order_" + time.Unix(begin, 0).Format("200601")

	// 1. redis 小时计数：sms:hour_request_num:{period}:{pid}:{cid} / sms:hour_request_error_num:...
	requestMap := map[string]int64{} // "pid:cid" -> num
	errorMap := map[string]int64{}
	keys, err := scanKeys(ctx, fmt.Sprintf("sms:hour_request*:%s:*:*", period))
	if err == nil && len(keys) > 0 {
		values := pipelineGet(ctx, keys)
		for k, n := range values {
			parts := strings.Split(k, ":")
			if len(parts) != 5 {
				continue
			}
			bizKey := parts[3] + ":" + parts[4]
			if parts[1] == "hour_request_num" {
				requestMap[bizKey] = n
			} else {
				errorMap[bizKey] = n
			}
		}
	}

	// 2. 订单分表：上一小时的订单数（按产品+渠道）
	dbMap := map[string]int64{}
	{
		var rows []struct {
			ProductID int   `gorm:"column:product_id"`
			ChannelID int   `gorm:"column:channel_id"`
			OrderNum  int64 `gorm:"column:order_num"`
		}
		err := database.DB().Table(orderTable).
			Select("product_id, channel_id, COUNT(id) AS order_num").
			Where("create_time >= ? AND create_time <= ?", begin, end).
			Group("product_id, channel_id").Scan(&rows).Error
		if err != nil && !isTableNotExistErr(err) {
			return 0, 0, 0, "订单聚合查询失败: " + err.Error()
		}
		for _, r := range rows {
			dbMap[fmt.Sprintf("%d:%d", r.ProductID, r.ChannelID)] = r.OrderNum
		}
	}

	// 3. 渠道 -> 资源方
	srcMap := map[int]int{}
	{
		var chans []struct {
			ID        int `gorm:"column:id"`
			SourceTyp int `gorm:"column:source_type"`
		}
		database.DB().Table("channel_config").Select("id, source_type").Scan(&chans)
		for _, ch := range chans {
			srcMap[ch.ID] = ch.SourceTyp
		}
	}

	// 4. 合并 upsert（按 period+product_id+channel_id）
	keySet := map[string]bool{}
	for k := range requestMap {
		keySet[k] = true
	}
	for k := range errorMap {
		keySet[k] = true
	}
	for k := range dbMap {
		keySet[k] = true
	}

	now := time.Now().Unix()
	for k := range keySet {
		parts := strings.Split(k, ":")
		if len(parts) != 2 {
			continue
		}
		pid, cid := 0, 0
		fmt.Sscanf(parts[0], "%d", &pid)
		fmt.Sscanf(parts[1], "%d", &cid)

		requestNum := requestMap[k]
		requestErrNum := errorMap[k]
		requestOkNum := requestNum - requestErrNum
		if requestOkNum < 0 {
			requestOkNum = 0
		}
		param := map[string]interface{}{
			"day":               day,
			"period":            period,
			"product_id":        pid,
			"channel_id":        cid,
			"source_type":       srcMap[cid],
			"order_num":         dbMap[k],
			"request_num":       requestNum,
			"request_error_num": requestErrNum,
			"request_ok_num":    requestOkNum,
		}
		where := map[string]interface{}{"period": period, "product_id": pid, "channel_id": cid}
		var existID int64
		database.DB().Table("order_stat_hour").Select("id").Where(where).Scan(&existID)
		var err error
		if existID > 0 {
			param["update_time"] = now
			err = database.DB().Table("order_stat_hour").Where(where).Updates(param).Error
		} else {
			param["create_time"] = now
			err = database.DB().Table("order_stat_hour").Create(param).Error
		}
		if err != nil {
			failNum++
			continue
		}
		successNum++
	}
	foundNum = len(keySet)

	// 5. 清理 72 小时前的 redis 计数 key
	delPeriod := time.Unix(begin-72*3600, 0).Format("2006010215")
	delKeys, _ := scanKeys(ctx, fmt.Sprintf("sms:hour_request*:%s:*:*", delPeriod))
	if len(delKeys) > 0 {
		pipelineDel(ctx, delKeys)
	}
	return foundNum, successNum, failNum, ""
}
