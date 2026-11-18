package handler

import (
	"time"

	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
)

// SysConfigList 参数列表
func SysConfigList(c *gin.Context) {
	page, size := pageParams(c)
	name := postOrQuery(c, "name")
	configKey := postOrQuery(c, "config_key")

	query := database.DB().Table("sys_config")
	if name != "" {
		query = query.Where("config_name LIKE ?", "%"+name+"%")
	}
	if configKey != "" {
		query = query.Where("config_key = ?", configKey)
	}
	var total int64
	query.Count(&total)

	var rows []map[string]interface{}
	query.Select("config_id, config_name, config_key, config_value, config_type, remark, create_time, update_time").
		Order("config_id ASC").Offset((page - 1) * size).Limit(size).
		Find(&rows)
	core.ReturnPage(c, 0, "success", rows, total)
}

// SysConfigAdd 新增/编辑参数
func SysConfigAdd(c *gin.Context) {
	id := postInt(c, "config_id", 0)
	name := postOrQuery(c, "config_name")
	configKey := postOrQuery(c, "config_key")
	configValue := postOrQuery(c, "config_value")
	if configKey == "" {
		core.ReturnJson(c, -1, "config_key 必填", nil)
		return
	}
	now := time.Now().Unix()
	if id > 0 {
		database.DB().Table("sys_config").Where("config_id = ?", id).Updates(map[string]interface{}{
			"config_name":  name,
			"config_key":   configKey,
			"config_value": configValue,
			"update_time":  now,
		})
	} else {
		var cnt int64
		database.DB().Table("sys_config").Where("config_key = ?", configKey).Count(&cnt)
		if cnt > 0 {
			core.ReturnJson(c, -1, "config_key already exists", nil)
			return
		}
		database.DB().Table("sys_config").Create(map[string]interface{}{
			"config_name":  name,
			"config_key":   configKey,
			"config_value": configValue,
			"config_type":  0,
			"create_time":  now,
		})
	}
	// 配置变更同步 redis 开关类配置
	syncConfigToRedis(configKey, configValue)
	core.ReturnJson(c, 0, "success", nil)
}

// SysConfigDelete 删除参数
func SysConfigDelete(c *gin.Context) {
	id := postInt(c, "config_id", 0)
	if id == 0 {
		core.ReturnJson(c, -1, "config_id 必填", nil)
		return
	}
	database.DB().Table("sys_config").Where("config_id = ?", id).Delete(map[string]interface{}{})
	core.ReturnJson(c, 0, "success", nil)
}

// SysConfigReset 一键重置（对齐原逻辑：恢复默认配置项）
func SysConfigReset(c *gin.Context) {
	defaults := []map[string]interface{}{
		{"config_name": "转换汇率", "config_key": "exchangeRate", "config_value": "6.5", "config_type": 0},
		{"config_name": "是否开启提前拿号", "config_key": "smsWsSwitch", "config_value": "0", "config_type": 0},
	}
	now := time.Now().Unix()
	for _, d := range defaults {
		var cnt int64
		database.DB().Table("sys_config").Where("config_key = ?", d["config_key"]).Count(&cnt)
		if cnt == 0 {
			d["create_time"] = now
			database.DB().Table("sys_config").Create(d)
		}
	}
	core.ReturnJson(c, 0, "success", nil)
}

// syncConfigToRedis 开关类配置同步 redis（对齐 syncRedisPoolSwitch 等）
func syncConfigToRedis(key, value string) {
	ctx := database.Ctx()
	switch key {
	case "smsWsSwitch":
		database.R().Set(ctx, database.K("pool_switch_key", nil), value, 0)
	}
}
