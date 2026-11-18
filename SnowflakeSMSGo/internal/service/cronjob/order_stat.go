// Package cronjob 定时脚本任务：对齐原 PHP crontab 调用的各个脚本服务。
// 每个脚本注册为一个 cron 类型任务，由 poller 引擎按 task_config 调度，
// 替代原 crontab + HTTP 触发方式。
package cronjob

import (
	"context"
	"fmt"
	"os"
	"path/filepath"
	"strconv"
	"strings"
	"time"

	"github.com/redis/go-redis/v9"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	"snowflake-sms/internal/service/poller"
)

func init() {
	poller.RegisterCron("order_stat_1", wrap(orderStat1))
	poller.RegisterCron("order_stat_2", wrap(orderStat2))
	poller.RegisterCron("order_stat_hour", wrap(orderStatHour))
	poller.RegisterCron("user_consume_stat", wrap(userConsumeStat))
	poller.RegisterCron("delete_order_before", wrap(deleteOrderBefore))
	poller.RegisterCron("update_product_limit", wrap(updateProductLimit))
	poller.RegisterCron("check_channel_limit", wrap(checkChannelLimit))
	poller.RegisterCron("expire_order_repair", wrap(expireOrderRepair))
	poller.RegisterCron("del_log_file", wrap(delLogFile))
	poller.RegisterCron("channel_score_report", wrap(channelScoreReport))
}

// wrap 适配 CronFunc 签名
func wrap(fn func(ctx context.Context) (int, int, int, string)) poller.CronFunc {
	return fn
}

// shanghai 中国时区（对齐 PHP Asia/Shanghai）
var shanghai = func() *time.Location {
	loc, err := time.LoadLocation("Asia/Shanghai")
	if err != nil {
		return time.FixedZone("CST", 8*3600)
	}
	return loc
}()

// pctStr 百分比字符串，对齐 PHP bcmul(bcdiv(a,b,4),100,2)：分母为 0 输出 "0%"，
// 否则先截断到 4 位小数再乘 100 保留 2 位（截断非四舍五入）
func pctStr(part, total int64) string {
	if total <= 0 {
		return "0%"
	}
	q4 := part * 10000 / total // 截断到 4 位小数的整数表示
	return fmt.Sprintf("%d.%02d%%", q4/100, q4%100)
}

// scanKeys SCAN 收集匹配 key
func scanKeys(ctx context.Context, pattern string) ([]string, error) {
	var keys []string
	iter := database.R().Scan(ctx, 0, pattern, 10000).Iterator()
	for iter.Next(ctx) {
		keys = append(keys, iter.Val())
	}
	return keys, iter.Err()
}

// pipelineGet 批量读取 string key 值（key -> int64，缺失为 0）
func pipelineGet(ctx context.Context, keys []string) map[string]int64 {
	out := make(map[string]int64, len(keys))
	rdb := database.R()
	for i := 0; i < len(keys); i += 1000 {
		end := i + 1000
		if end > len(keys) {
			end = len(keys)
		}
		batch := keys[i:end]
		pipe := rdb.Pipeline()
		cmds := make([]*redis.StringCmd, len(batch))
		for j, k := range batch {
			cmds[j] = pipe.Get(ctx, k)
		}
		pipe.Exec(ctx)
		for j, k := range batch {
			n, _ := strconv.ParseInt(cmds[j].Val(), 10, 64)
			out[k] = n
		}
	}
	return out
}

// pipelineDel 批量删除 key
func pipelineDel(ctx context.Context, keys []string) {
	rdb := database.R()
	for i := 0; i < len(keys); i += 1000 {
		end := i + 1000
		if end > len(keys) {
			end = len(keys)
		}
		pipe := rdb.Pipeline()
		for _, k := range keys[i:end] {
			pipe.Del(ctx, k)
		}
		pipe.Exec(ctx)
	}
}

// ---------------------------------------------------------------------------
// 订单统计脚本（对齐 PHP OrderStatService + crontab orderStat?type=1/2）
// type=1 按 country_code 聚合写 order_stat；type=2 按 real_country_code 聚合写 order_aa_stat
// ---------------------------------------------------------------------------

func orderStat1(ctx context.Context) (int, int, int, string) {
	return orderStat(ctx, 1)
}

func orderStat2(ctx context.Context) (int, int, int, string) {
	return orderStat(ctx, 2)
}

// statDBRow 订单聚合行
type statDBRow struct {
	UserID    int    `gorm:"column:user_id"`
	ProductID int    `gorm:"column:product_id"`
	ChannelID int    `gorm:"column:channel_id"`
	Country   string `gorm:"column:country_code"`
	OrderNum  int64  `gorm:"column:order_num"`
	Success   int64  `gorm:"column:success_num"`
	Integral  int64  `gorm:"column:total_integral"`
}

func orderStat(ctx context.Context, typ int) (foundNum, successNum, failNum int, errMsg string) {
	// 统计昨天（中国时区）
	nowSH := time.Now().In(shanghai)
	yesterday := nowSH.AddDate(0, 0, -1)
	begin := time.Date(yesterday.Year(), yesterday.Month(), yesterday.Day(), 0, 0, 0, 0, shanghai).Unix()
	end := begin + 86400 - 1
	period := time.Unix(begin, 0).In(shanghai).Format("20060102")
	orderTable := "order_" + time.Unix(begin, 0).In(shanghai).Format("200601")
	statTable := "order_stat"
	if typ == 2 {
		statTable = "order_aa_stat"
	}

	// 读取 redis 快照（type=1 生成快照文件，type=2 复用；对齐 PHP request_redis.txt 机制）
	redisMap, redisErrMap, snapErr := loadRequestSnapshot(ctx, period)

	// 订单聚合
	countryField := "country_code"
	statusFilter := "status < 4"
	if typ == 2 {
		countryField = "real_country_code"
		statusFilter = "1=1"
	}
	var dbRows []statDBRow
	err := database.DB().Table(orderTable).
		Select("user_id, product_id, channel_id, "+countryField+" AS country_code, "+
			"COUNT(id) AS order_num, "+
			"SUM(IF(status = 1, 1, 0)) AS success_num, "+
			"SUM(integral - return_integral) AS total_integral").
		Where("create_time >= ? AND create_time <= ?", begin, end).
		Where(statusFilter).
		Group("user_id, product_id, channel_id, " + countryField).
		Scan(&dbRows).Error
	if err != nil && !isTableNotExistErr(err) {
		return 0, 0, 0, "订单聚合查询失败: " + err.Error()
	}

	// DB 数据 map：key = uid:pid:cid:country
	dbMap := map[string]statDBRow{}
	for _, r := range dbRows {
		c := strings.ToUpper(strings.TrimSpace(r.Country))
		if typ == 1 && c == "" {
			c = "AA"
		}
		if typ == 2 {
			if c == "" {
				continue
			}
			if c == "AA" {
				continue
			}
		}
		r.Country = c
		dbMap[fmt.Sprintf("%d:%d:%d:%s", r.UserID, r.ProductID, r.ChannelID, c)] = r
	}

	// 合并 redis / DB 的 key 集合
	keySet := map[string]bool{}
	for k := range dbMap {
		keySet[k] = true
	}
	for k := range redisMap {
		keySet[k] = true
	}
	for k := range redisErrMap {
		keySet[k] = true
	}

	// 渠道 -> 资源方映射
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

	now := time.Now().Unix()
	for k := range keySet {
		parts := strings.Split(k, ":")
		if len(parts) != 4 {
			continue
		}
		uid, _ := strconv.Atoi(parts[0])
		pid, _ := strconv.Atoi(parts[1])
		cid, _ := strconv.Atoi(parts[2])
		country := parts[3]

		row := dbMap[k]
		orderNum := row.OrderNum
		success := row.Success
		failNum2 := orderNum - success
		totalIntegral := row.Integral
		requestNum := redisMap[k]
		requestErrNum := redisErrMap[k]
		requestOkNum := requestNum - requestErrNum
		if requestOkNum < 0 {
			requestOkNum = 0
		}

		param := map[string]interface{}{
			"period":            period,
			"user_id":           uid,
			"product_id":        pid,
			"channel_id":        cid,
			"country_code":      country,
			"source_type":       srcMap[cid],
			"request_num":       requestNum,
			"request_error_num": requestErrNum,
			"request_ok_num":    requestOkNum,
			"order_num":         orderNum,
			"success_num":       success,
			"fail_num":          failNum2,
			"success_ratio":     pctStr(success, orderNum),
			"request_ratio":     pctStr(orderNum, requestOkNum),
			"request_ok_ratio":  pctStr(requestOkNum, requestNum),
			"total_integral":    totalIntegral,
		}
		where := map[string]interface{}{
			"period": period, "user_id": uid, "product_id": pid, "channel_id": cid, "country_code": country,
		}
		var existID int64
		database.DB().Table(statTable).Select("id").Where(where).Scan(&existID)
		if existID > 0 {
			param["update_time"] = now
			if err := database.DB().Table(statTable).Where(where).Updates(param).Error; err != nil {
				failNum++
				continue
			}
		} else {
			param["create_time"] = now
			if err := database.DB().Table(statTable).Create(param).Error; err != nil {
				failNum++
				continue
			}
		}
		successNum++
	}
	foundNum = len(keySet)
	_ = snapErr

	// type=2：清理 3 天前的 redis 计数 key；跑当天数据时删除快照文件
	if typ == 2 {
		delPeriod := time.Unix(begin-72*3600, 0).In(shanghai).Format("20060102")
		delKeys, _ := scanKeys(ctx, fmt.Sprintf("sms:user_request*:%s:*:*:*:*", delPeriod))
		if len(delKeys) > 0 {
			pipelineDel(ctx, delKeys)
		}
		if period == nowSH.Format("20060102") {
			os.Remove(snapshotFilePath())
		}
	}
	return foundNum, successNum, failNum, ""
}

// snapshotFilePath 快照文件：log/{运行当天Ymd}/request_redis.txt（注意是运行当天，不是统计日）
func snapshotFilePath() string {
	day := time.Now().Format("20060102")
	return filepath.Join("log", day, "request_redis.txt")
}

// loadRequestSnapshot 读取请求计数快照：先尝试同步文件（type=1 写过），没有再 SCAN redis
// 返回 (请求数map, 异常数map)，key = "uid:pid:cid:country"
func loadRequestSnapshot(ctx context.Context, period string) (map[string]int64, map[string]int64, error) {
	file := snapshotFilePath()
	data, err := os.ReadFile(file)

	// 解析一行 "key-num"
	parseLine := func(line string) (string, int64, bool) {
		idx := strings.LastIndex(line, "-")
		if idx <= 0 {
			return "", 0, false
		}
		key := line[:idx]
		num, _ := strconv.ParseInt(line[idx+1:], 10, 64)
		return key, num, true
	}

	requestMap := map[string]int64{}
	errorMap := map[string]int64{}

	if err == nil && len(data) > 0 {
		for _, line := range strings.Split(string(data), "\n") {
			line = strings.TrimSpace(line)
			if line == "" {
				continue
			}
			fullKey, num, ok := parseLine(line)
			if !ok {
				continue
			}
			parts := strings.Split(fullKey, ":")
			if len(parts) != 7 {
				continue
			}
			bizKey := fmt.Sprintf("%s:%s:%s:%s", parts[3], parts[4], parts[5], parts[6])
			if parts[1] == "user_request_num" {
				requestMap[bizKey] = num
			} else {
				errorMap[bizKey] = num
			}
		}
		return requestMap, errorMap, nil
	}

	// SCAN redis
	keys, err := scanKeys(ctx, fmt.Sprintf("sms:user_request*:%s:*:*:*:*", period))
	if err != nil {
		return requestMap, errorMap, err
	}
	values := pipelineGet(ctx, keys)
	var sb strings.Builder
	for _, k := range keys {
		parts := strings.Split(k, ":")
		if len(parts) != 7 {
			continue
		}
		bizKey := fmt.Sprintf("%s:%s:%s:%s", parts[3], parts[4], parts[5], parts[6])
		if parts[1] == "user_request_num" {
			requestMap[bizKey] = values[k]
		} else {
			errorMap[bizKey] = values[k]
		}
		sb.WriteString(fmt.Sprintf("%s-%d\n", k, values[k]))
	}
	if sb.Len() > 0 {
		if dir := filepath.Dir(file); os.MkdirAll(dir, 0o755) == nil {
			os.WriteFile(file, []byte(sb.String()), 0o644)
		}
	}
	return requestMap, errorMap, nil
}

func isTableNotExistErr(err error) bool {
	return err != nil && (strings.Contains(err.Error(), "doesn't exist") || strings.Contains(err.Error(), "1146"))
}

// core 引用防未使用（部分任务共用日志）
var _ = core.Logf
