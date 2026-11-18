package handler

import (
	"fmt"
	"strconv"
	"sync"
	"time"

	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	"snowflake-sms/internal/provider"
	"snowflake-sms/internal/service/ordersvc"
)

// ChannelScoreList 渠道余额列表
func ChannelScoreList(c *gin.Context) {
	page, size := pageParams(c)
	name := postOrQuery(c, "name")
	sourceType := postInt(c, "source_type", 0)

	query := database.DB().Table("channel_score")
	if name != "" {
		query = query.Where("name LIKE ?", "%"+name+"%")
	}
	if sourceType > 0 {
		query = query.Where("source_type = ?", sourceType)
	}
	var total int64
	query.Count(&total)
	var rows []map[string]interface{}
	query.Order("id ASC").Offset((page - 1) * size).Limit(size).Find(&rows)

	// 上次同步时间（前端展示用）
	var lastSync int64
	database.DB().Table("channel_score").Select("MAX(sync_time)").Scan(&lastSync)

	core.ReturnPage(c, 0, "success", rows, total, gin.H{"last_sync_time": lastSync})
}

// ChannelScoreAdd 新增/编辑渠道余额记录
func ChannelScoreAdd(c *gin.Context) {
	id := postInt(c, "id", 0)
	name := postOrQuery(c, "name")
	sourceType := postInt(c, "source_type", 0)
	sourceAccount := postOrQuery(c, "source_account")
	sourcePassword := postOrQuery(c, "source_password")
	remark := postOrQuery(c, "remark")
	status := postInt(c, "status", 1)
	if name == "" || sourceType == 0 {
		core.ReturnJson(c, -1, "name/source_type 必填", nil)
		return
	}
	now := time.Now().Unix()
	if id > 0 {
		database.DB().Table("channel_score").Where("id = ?", id).Updates(map[string]interface{}{
			"name": name, "source_type": sourceType, "source_account": sourceAccount,
			"source_password": sourcePassword, "remark": remark, "status": status,
			"update_time": now,
		})
	} else {
		database.DB().Table("channel_score").Create(map[string]interface{}{
			"name": name, "source_type": sourceType, "source_account": sourceAccount,
			"source_password": sourcePassword, "remark": remark, "status": status,
			"create_time": now, "update_time": now,
		})
	}
	core.ReturnJson(c, 0, "success", nil)
}

// ChannelScoreDel 删除渠道余额记录
func ChannelScoreDel(c *gin.Context) {
	id := postInt(c, "id", 0)
	if id == 0 {
		core.ReturnJson(c, -1, "id 必填", nil)
		return
	}
	database.DB().Table("channel_score").Where("id = ?", id).Delete(map[string]interface{}{})
	core.ReturnJson(c, 0, "success", nil)
}

// GetSourceScore 同步资源方余额（协程并发查询各渠道余额）
// 原 PHP 的 ChannelScoreService 仓库中缺失，按各资源方余额接口实现
func GetSourceScore(c *gin.Context) {
	var scores []map[string]interface{}
	database.DB().Table("channel_score").Where("status = 1").Order("id ASC").Find(&scores)

	channelCfg := ordersvc.GetRedisChannelConfig()

	var wg sync.WaitGroup
	var mu sync.Mutex
	now := time.Now().Unix()

	for _, row := range scores {
		id := toInt64(row["id"])
		sourceType := toInt(row["source_type"])
		cfg, ok := channelCfg[toInt(row["source_type"])]
		// channel_score 记录可能未关联 channel_config，此时仅按 sourceType 查第一个匹配渠道
		if !ok {
			for _, ch := range channelCfg {
				if ch.SourceType == sourceType {
					cfg = ch
					ok = true
					break
				}
			}
		}
		if !ok {
			continue
		}
		wg.Add(1)
		go func(id int64, sourceType int, ch provider.Channel) {
			defer wg.Done()
			balance, msg := fetchSourceBalance(sourceType, ch)
			mu.Lock()
			defer mu.Unlock()
			fields := map[string]interface{}{
				"sync_time": now,
				"sync_msg":  msg,
			}
			if balance >= 0 {
				fields["source_score"] = balance
			}
			database.DB().Table("channel_score").Where("id = ?", id).Updates(fields)
		}(id, sourceType, provider.Channel{Channel: cfg.Channel, SecretKey: cfg.SecretKey, CurlIP: cfg.CurlIP})
	}
	wg.Wait()

	// 返回最新列表
	var rows []map[string]interface{}
	database.DB().Table("channel_score").Where("status = 1").Order("id ASC").Find(&rows)
	core.ReturnJson(c, 0, "success", rows)
}

// fetchSourceBalance 按资源方类型查余额，返回 (余额, 信息)；-1 表示失败
func fetchSourceBalance(sourceType int, ch provider.Channel) (int64, string) {
	switch sourceType {
	case 1:
		res, err := provider.ApiOne{}.QueryScore(map[string]interface{}{}, ch)
		if err != nil {
			return -1, err.Error()
		}
		return scoreFromMap(res, "score", "integral", "balance")
	case 2:
		res, err := provider.ApiTwo{}.UserBalance(map[string]interface{}{}, ch)
		if err != nil {
			return -1, err.Error()
		}
		return scoreFromMap(res, "data", "score", "balance")
	case 3:
		res, err := provider.ApiThree{}.Balance(map[string]interface{}{}, ch)
		if err != nil {
			return -1, err.Error()
		}
		return scoreFromMap(res, "balance", "data", "score")
	case 4:
		res, err := provider.ApiFour{}.Balance(map[string]interface{}{}, ch)
		if err != nil {
			return -1, err.Error()
		}
		return scoreFromMap(res, "balance", "data", "score")
	case 6:
		res, err := provider.ApiSix{}.GetBalance(map[string]interface{}{}, ch)
		if err != nil {
			return -1, err.Error()
		}
		return scoreFromMap(res, "balance", "score")
	case 7:
		res, err := provider.ApiSeven{}.GetBalance(map[string]interface{}{}, ch)
		if err != nil {
			return -1, err.Error()
		}
		return scoreFromMap(res, "balance", "score")
	case 9:
		res, err := provider.ApiNine{}.Inventory(map[string]interface{}{}, ch)
		if err != nil {
			return -1, err.Error()
		}
		return scoreFromMap(res, "e", "balance", "score")
	case 12:
		res, err := provider.ApiTwelve{}.Balance(map[string]interface{}{}, ch)
		if err != nil {
			return -1, err.Error()
		}
		return scoreFromMap(res, "Data", "balance", "score")
	case 13:
		res, err := provider.ApiThirteen{}.UserInfo(map[string]interface{}{}, ch)
		if err != nil {
			return -1, err.Error()
		}
		return scoreFromMap(res, "data", "balance", "score")
	case 15:
		res, err := provider.ApiFiveteen{}.Inventory(map[string]interface{}{}, ch)
		if err != nil {
			return -1, err.Error()
		}
		return scoreFromMap(res, "e", "balance", "score")
	case 17:
		res, err := provider.ApiSeventeen{}.Balance(map[string]interface{}{}, ch)
		if err != nil {
			return -1, err.Error()
		}
		return scoreFromMap(res, "data", "balance", "score")
	default:
		return -1, fmt.Sprintf("source_type %d 未配置余额接口", sourceType)
	}
}

// scoreFromMap 从 map 的多个可能字段中取余额
func scoreFromMap(m map[string]interface{}, keys ...string) (int64, string) {
	for _, k := range keys {
		if v, ok := m[k]; ok {
			switch t := v.(type) {
			case float64:
				return int64(t), "success"
			case string:
				if n, err := strconv.ParseInt(t, 10, 64); err == nil {
					return n, "success"
				}
				if f, err := strconv.ParseFloat(t, 64); err == nil {
					return int64(f), "success"
				}
			case map[string]interface{}:
				if n, ok2 := t["balance"].(float64); ok2 {
					return int64(n), "success"
				}
				if n, ok2 := t["score"].(float64); ok2 {
					return int64(n), "success"
				}
			}
		}
	}
	return -1, "balance field not found"
}
