package handler

import (
	"encoding/json"
	"fmt"
	"strings"
	"time"

	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	"snowflake-sms/internal/service/ordersvc"
)

// sourceTypeMap 资源方映射（对齐 BaseService::sourceTypeMap）
var sourceTypeMap = map[int]string{
	1: "Y1Origin", 2: "GAGA", 3: "YH-New", 4: "YH", 5: "xiaonan",
	6: "Bower", 7: "Tiger", 8: "xiaonan3", 9: "Luckabc", 10: "Y1",
	11: "Custom", 12: "SmsBnb", 13: "Mwze167", 14: "I18nvc",
	15: "Opnuhs", 16: "Durianrcs", 17: "DigGold", 18: "S3",
}

// ChannelList 渠道列表
func ChannelList(c *gin.Context) {
	page, size := pageParams(c)
	name := postOrQuery(c, "name")
	status := postInt(c, "status", 0)
	sourceType := postInt(c, "source_type", 0)

	query := database.DB().Table("channel_config")
	if name != "" {
		query = query.Where("name LIKE ?", "%"+name+"%")
	}
	if status > 0 {
		query = query.Where("status = ?", status)
	} else {
		// 默认不展示已删除（status=3）的渠道
		query = query.Where("status <> 3")
	}
	if sourceType > 0 {
		query = query.Where("source_type = ?", sourceType)
	}
	var total int64
	query.Count(&total)

	var rows []map[string]interface{}
	query.Order("id ASC").Offset((page - 1) * size).Limit(size).Find(&rows)

	// 附加限制产品
	ids := []int{}
	for _, r := range rows {
		ids = append(ids, toInt(r["id"]))
	}
	limitMap := map[int][]int{}
	if len(ids) > 0 {
		var limits []map[string]interface{}
		database.DB().Table("channel_config_limit").
			Select("channel_id, product_id").Where("channel_id IN ?", ids).Where("status = 1").
			Find(&limits)
		for _, l := range limits {
			cid := toInt(l["channel_id"])
			limitMap[cid] = append(limitMap[cid], toInt(l["product_id"]))
		}
	}
	for _, r := range rows {
		cid := toInt(r["id"])
		pids := limitMap[cid]
		if pids == nil {
			pids = []int{}
		}
		r["config_pids"] = pids
	}
	// 附加展示字段：渠道来源名称（前端表格 source_name 列）
	for _, r := range rows {
		r["source_name"] = sourceTypeMap[toInt(r["source_type"])]
	}
	// 附加展示字段：已限制拿号产品名称（前端表格 limit_product_name 列）
	if len(ids) > 0 {
		pnameMap := map[int]string{}
		var prods []map[string]interface{}
		database.DB().Table("products").Select("product_id, name").Find(&prods)
		for _, p := range prods {
			pnameMap[toInt(p["product_id"])] = fmt.Sprint(p["name"])
		}
		for _, r := range rows {
			names := []string{}
			if pids, ok := r["config_pids"].([]int); ok {
				for _, pid := range pids {
					if n, ok2 := pnameMap[pid]; ok2 {
						names = append(names, n)
					}
				}
			}
			r["limit_product_name"] = strings.Join(names, ",")
		}
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// ChannelAdd 新增/编辑渠道
func ChannelAdd(c *gin.Context) {
	id := postInt(c, "id", 0)
	name := postOrQuery(c, "name")
	channel := postOrQuery(c, "channel")
	secretKey := postOrQuery(c, "secretkey")
	status := postInt(c, "status", 1)
	remark := postOrQuery(c, "remark")
	sourceType := postInt(c, "source_type", 0)
	curlIP := postOrQuery(c, "curl_ip")
	chn := postOrQuery(c, "chn")
	currency := postOrQuery(c, "currency")
	reqRate := postInt(c, "req_rate", 100)
	cp := postOrQuery(c, "cp")
	isFetchLog := postInt(c, "is_fetch_log", 2)
	if isFetchLog != 1 {
		isFetchLog = 2
	}

	if name == "" || channel == "" || sourceType == 0 {
		core.ReturnJson(c, -1, "name/channel/source_type 必填", nil)
		return
	}
	now := time.Now().Unix()
	if id > 0 {
		database.DB().Table("channel_config").Where("id = ?", id).Updates(map[string]interface{}{
			"name": name, "channel": channel, "secretkey": secretKey, "status": status,
			"remark": remark, "source_type": sourceType, "curl_ip": curlIP, "chn": chn,
			"currency": currency, "req_rate": reqRate, "cp": cp, "update_time": now,
			"is_fetch_log": isFetchLog,
		})
	} else {
		err := database.DB().Table("channel_config").Create(map[string]interface{}{
			"name": name, "channel": channel, "secretkey": secretKey, "status": status,
			"remark": remark, "source_type": sourceType, "curl_ip": curlIP, "chn": chn,
			"currency": currency, "req_rate": reqRate, "cp": cp,
			"create_time": now, "update_time": now,
			"is_fetch_log": isFetchLog,
		}).Error
		if err != nil {
			core.ReturnJson(c, -1, err.Error(), nil)
			return
		}
	}
	// 同步 redis 渠道配置
	ordersvc.SyncRedisChannelConfig()
	core.ReturnJson(c, 0, "success", nil)
}

// ChannelDel 删除渠道（软删 status=3）
func ChannelDel(c *gin.Context) {
	id := postInt(c, "id", 0)
	if id == 0 {
		core.ReturnJson(c, -1, "id 必填", nil)
		return
	}
	res := database.DB().Table("channel_config").Where("id = ?", id).
		Updates(map[string]interface{}{"status": 3, "update_time": time.Now().Unix()})
	if res.Error != nil {
		core.Logf("channel", "删除渠道失败: %v", res.Error)
		core.ReturnJson(c, -1, "删除失败: "+res.Error.Error(), nil)
		return
	}
	if res.RowsAffected == 0 {
		core.ReturnJson(c, -1, "渠道不存在或已删除", nil)
		return
	}
	ordersvc.SyncRedisChannelConfig()
	core.ReturnJson(c, 0, "success", nil)
}

// SetChannelLimit 设置渠道产品限制
func SetChannelLimit(c *gin.Context) {
	channelID := postInt(c, "channel_id", 0)
	productIDs := splitInts(postOrQuery(c, "product_ids"))
	if channelID == 0 {
		core.ReturnJson(c, -1, "channel_id 必填", nil)
		return
	}
	now := time.Now().Unix()
	// 该渠道现有启用的限制
	var existing []map[string]interface{}
	database.DB().Table("channel_config_limit").Select("id, product_id").
		Where("channel_id = ?", channelID).Where("status = 1").Find(&existing)
	existMap := map[int]int{}
	for _, e := range existing {
		existMap[toInt(e["product_id"])] = toInt(e["id"])
	}
	want := map[int]bool{}
	for _, pid := range productIDs {
		want[pid] = true
		if _, ok := existMap[pid]; !ok {
			// 新增
			database.DB().Table("channel_config_limit").Create(map[string]interface{}{
				"channel_id": channelID, "product_id": pid, "status": 1,
				"create_time": now, "update_time": now,
			})
		}
	}
	// 移除不再限制的产品
	for pid, lid := range existMap {
		if !want[pid] {
			database.DB().Table("channel_config_limit").Where("id = ?", lid).
				Updates(map[string]interface{}{"status": 2, "update_time": now})
		}
	}
	core.ReturnJson(c, 0, "success", nil)
}

// GetAllSourceType 全部资源方类型
func GetAllSourceType(c *gin.Context) {
	list := []map[string]interface{}{}
	for i := 1; i <= 18; i++ {
		list = append(list, map[string]interface{}{
			"source_type": i,
			"name":        sourceTypeMap[i],
		})
	}
	core.ReturnJson(c, 0, "success", list)
}

// SetCountryPrice 渠道国家价格配置
func SetCountryPrice(c *gin.Context) {
	channelID := postInt(c, "channel_id", 0)
	cp := postOrQuery(c, "cp")
	if channelID == 0 {
		core.ReturnJson(c, -1, "channel_id 必填", nil)
		return
	}
	// 校验 JSON
	if cp != "" && !json.Valid([]byte(cp)) {
		core.ReturnJson(c, -1, "cp 必须是 JSON", nil)
		return
	}
	database.DB().Table("channel_config").Where("id = ?", channelID).
		Updates(map[string]interface{}{"cp": cp, "update_time": time.Now().Unix()})
	core.ReturnJson(c, 0, "success", nil)
}

// SetCountry 渠道国家配置
func SetCountry(c *gin.Context) {
	channelID := postInt(c, "channel_id", 0)
	chn := strings.TrimSpace(postOrQuery(c, "chn"))
	if channelID == 0 {
		core.ReturnJson(c, -1, "channel_id 必填", nil)
		return
	}
	database.DB().Table("channel_config").Where("id = ?", channelID).
		Updates(map[string]interface{}{"chn": chn, "update_time": time.Now().Unix()})
	core.ReturnJson(c, 0, "success", nil)
}
