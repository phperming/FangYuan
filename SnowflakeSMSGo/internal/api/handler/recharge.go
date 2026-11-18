package handler

import (
	"encoding/csv"
	"fmt"
	"strconv"
	"strings"
	"time"

	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
)

// ---------------------------------------------------------------------------
// 消费管理
// ---------------------------------------------------------------------------

// RechargeList 消费管理-充值记录列表（user_recharge_alone）
// 对齐 RechargeService::list：仅支持用户名/时间范围过滤（alone 表无 order_name 列）
// 非管理员不展示备注
func RechargeList(c *gin.Context) {
	page, size := pageParams(c)
	username := strings.TrimSpace(postOrQuery(c, "username"))
	typ := postInt(c, "type", 0)
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	query := database.DB().Table("user_recharge_alone")
	if username != "" {
		query = query.Where("user_id IN ?", hlpUserIDsByName(username))
	}
	if typ > 0 {
		query = query.Where("type = ?", typ)
	}
	if beginTime > 0 {
		query = query.Where("create_time >= ?", beginTime)
	}
	if endTime > 0 {
		query = query.Where("create_time <= ?", endTime)
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}

	var total int64
	if err := query.Count(&total).Error; err != nil {
		core.Logf("recharge", "充值记录总数失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Order("id DESC").
		Offset((page - 1) * size).Limit(size).
		Scan(&rows).Error; err != nil {
		core.Logf("recharge", "充值记录列表失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	isAdmin := hlpIsAdmin(c)
	userNames := hlpUserNameMap()
	for _, row := range rows {
		row["username"] = userNames[toInt(row["user_id"])]
		row["create_time"] = hlpDateTime(hlpNum(row["create_time"]))
		// 如果不是管理员，则不用展示备注
		if !isAdmin {
			row["remark"] = ""
		}
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// UserConsumeList 消费管理-用户消费列表（user LEFT JOIN user_recharge，type in 2,3 支出合计）
func UserConsumeList(c *gin.Context) {
	page, size := pageParams(c)
	username := strings.TrimSpace(postOrQuery(c, "username"))
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	joinCond := "a.id = b.user_id AND b.type IN (2,3)"
	if beginTime > 0 {
		joinCond += " AND b.create_time >= " + strconv.FormatInt(beginTime, 10)
	}
	if endTime > 0 {
		joinCond += " AND b.create_time < " + strconv.FormatInt(endTime, 10)
	}

	query := database.DB().Table("user a").
		Select("a.id AS user_id, ABS(SUM(b.integral)) AS total_integral, a.username").
		Joins("LEFT JOIN user_recharge b ON " + joinCond).
		Where("a.id > 0")
	if username != "" {
		query = query.Where("a.id IN ?", hlpUserIDsByName(username))
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("a.id IN ?", scope)
	}

	var total int64
	if err := query.Group("a.id").Count(&total).Error; err != nil {
		core.Logf("recharge", "用户消费总数失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Group("a.id").
		Order("total_integral DESC, a.id DESC").
		Offset((page - 1) * size).Limit(size).
		Scan(&rows).Error; err != nil {
		core.Logf("recharge", "用户消费列表失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	for _, row := range rows {
		row["total_integral"] = hlpNum(row["total_integral"])
		row["type"] = 3
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// ChannelConsumeList 消费管理-渠道消费列表（user_recharge 按 天+渠道 聚合，type in 2,3）
func ChannelConsumeList(c *gin.Context) {
	page, size := pageParams(c)
	channelname := strings.TrimSpace(postOrQuery(c, "channelname"))
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	query := database.DB().Table("user_recharge").
		Where("type IN (2,3)")
	if channelname != "" {
		query = query.Where("channel_id IN ?", hlpChannelIDsByName(channelname))
	}
	if beginTime > 0 {
		query = query.Where("create_time >= ?", beginTime)
	}
	if endTime > 0 {
		query = query.Where("create_time < ?", endTime)
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}

	sel := "channel_id, ABS(SUM(integral)) AS total_integral, " +
		"DATE_FORMAT(FROM_UNIXTIME(create_time), '%Y-%m-%d') AS days"
	group := "days, channel_id"

	var total int64
	if err := query.Select(sel).Group(group).Count(&total).Error; err != nil {
		core.Logf("recharge", "渠道消费总数失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Select(sel).Group(group).
		Order("days DESC, channel_id ASC").
		Offset((page - 1) * size).Limit(size).
		Scan(&rows).Error; err != nil {
		core.Logf("recharge", "渠道消费列表失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	channelNames := hlpChannelNameMap()
	for _, row := range rows {
		row["days"] = hlpStr(row["days"])
		row["total_integral"] = hlpNum(row["total_integral"])
		row["type"] = 3
		row["channelname"] = channelNames[toInt(row["channel_id"])]
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// ProductConsumeList 消费管理-项目消费列表（user_recharge 按 天+用户+产品+渠道 聚合，type in 2,3）
func ProductConsumeList(c *gin.Context) {
	page, size := pageParams(c)
	username := strings.TrimSpace(postOrQuery(c, "username"))
	channelname := strings.TrimSpace(postOrQuery(c, "channelname"))
	productname := strings.TrimSpace(postOrQuery(c, "productname"))
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	query := database.DB().Table("user_recharge").
		Where("type IN (2,3)")
	if username != "" {
		query = query.Where("user_id IN ?", hlpUserIDsByName(username))
	}
	if channelname != "" {
		query = query.Where("channel_id IN ?", hlpChannelIDsByName(channelname))
	}
	if productname != "" {
		query = query.Where("product_id IN ?", hlpProductIDsByName(productname))
	}
	if beginTime > 0 {
		query = query.Where("create_time >= ?", beginTime)
	}
	if endTime > 0 {
		query = query.Where("create_time < ?", endTime)
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}

	sel := "user_id, product_id, channel_id, ABS(SUM(integral)) AS total_integral, " +
		"DATE_FORMAT(FROM_UNIXTIME(create_time), '%Y-%m-%d') AS days"
	group := "days, user_id, product_id, channel_id"

	var total int64
	if err := query.Select(sel).Group(group).Count(&total).Error; err != nil {
		core.Logf("recharge", "项目消费总数失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Select(sel).Group(group).
		Order("days DESC, channel_id ASC").
		Offset((page - 1) * size).Limit(size).
		Scan(&rows).Error; err != nil {
		core.Logf("recharge", "项目消费列表失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	userNames := hlpUserNameMap()
	channelNames := hlpChannelNameMap()
	productNames := hlpProductNameMap()
	for _, row := range rows {
		row["days"] = hlpStr(row["days"])
		row["total_integral"] = hlpNum(row["total_integral"])
		row["type"] = 3
		row["username"] = userNames[toInt(row["user_id"])]
		row["channelname"] = channelNames[toInt(row["channel_id"])]
		row["productname"] = productNames[toInt(row["product_id"])]
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// RemainIntegralList 消费管理-客户积分列表（user_consume_stat 每日剩余积分快照）
// 对齐 RechargeService::remainIntegralList：只展示有变动的数据；非管理员只看名下用户
func RemainIntegralList(c *gin.Context) {
	page, size := pageParams(c)
	username := strings.TrimSpace(postOrQuery(c, "username"))
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	query := database.DB().Table("user_consume_stat a").
		Select("a.*, b.username").
		Joins("LEFT JOIN user b ON a.user_id = b.id").
		Where("(a.total_integral > 0 OR a.before_integral <> a.after_integral)")
	if username != "" {
		query = query.Where("b.username LIKE ?", "%"+username+"%")
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		uid := currentUserID(c)
		query = query.Where("(b.top_uid = ? OR b.p_uid = ?)", uid, uid)
	}
	if beginTime > 0 {
		query = query.Where("a.period >= ?", hlpDate(beginTime))
	}
	if endTime > 0 {
		query = query.Where("a.period <= ?", hlpDate(endTime))
	}

	var total int64
	if err := query.Count(&total).Error; err != nil {
		core.Logf("recharge", "剩余积分总数失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Order("a.period DESC, a.user_id DESC").
		Offset((page - 1) * size).Limit(size).
		Scan(&rows).Error; err != nil {
		core.Logf("recharge", "剩余积分列表失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	for _, row := range rows {
		row["period"] = hlpStr(row["period"])
		row["username"] = hlpStr(row["username"])
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// RemainIntegralListExport 消费管理-客户积分列表-导出 CSV（对齐 RemainIntegralList 过滤条件，不分页）
func RemainIntegralListExport(c *gin.Context) {
	username := strings.TrimSpace(postOrQuery(c, "username"))
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	query := database.DB().Table("user_consume_stat a").
		Select("a.*, b.username").
		Joins("LEFT JOIN user b ON a.user_id = b.id").
		Where("(a.total_integral > 0 OR a.before_integral <> a.after_integral)")
	if username != "" {
		query = query.Where("b.username LIKE ?", "%"+username+"%")
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		uid := currentUserID(c)
		query = query.Where("(b.top_uid = ? OR b.p_uid = ?)", uid, uid)
	}
	if beginTime > 0 {
		query = query.Where("a.period >= ?", hlpDate(beginTime))
	}
	if endTime > 0 {
		query = query.Where("a.period <= ?", hlpDate(endTime))
	}

	rows := make([]map[string]interface{}, 0)
	if err := query.Order("a.period DESC, a.user_id DESC").Limit(50000).Scan(&rows).Error; err != nil {
		core.Logf("recharge", "剩余积分导出失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	c.Header("Content-Type", "text/csv; charset=utf-8")
	c.Header("Content-Disposition", `attachment; filename="客户积分导出.csv"`)
	w := csv.NewWriter(c.Writer)
	w.Write([]string{"\xEF\xBB\xBF" + "期数", "用户ID", "用户名", "消费前积分", "当日消费", "剩余积分", "创建时间", "更新时间"})
	for _, r := range rows {
		w.Write([]string{
			hlpStr(r["period"]),
			fmt.Sprint(r["user_id"]),
			hlpStr(r["username"]),
			fmt.Sprint(r["before_integral"]),
			fmt.Sprint(r["total_integral"]),
			fmt.Sprint(r["after_integral"]),
			time.Unix(toInt64(r["create_time"]), 0).Format("2006-01-02 15:04:05"),
			time.Unix(toInt64(r["update_time"]), 0).Format("2006-01-02 15:04:05"),
		})
	}
	w.Flush()
}

// RechargeListExport 消费管理-充值记录列表-导出 CSV（对齐 RechargeService::listExport，type=1 充值）
// 注意 user_recharge_alone 无 order_name 列，导出不做订单名过滤
func RechargeListExport(c *gin.Context) {
	username := strings.TrimSpace(postOrQuery(c, "username"))
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	query := database.DB().Table("user_recharge_alone").Where("type = 1")
	if username != "" {
		query = query.Where("user_id IN ?", hlpUserIDsByName(username))
	}
	if beginTime > 0 {
		query = query.Where("create_time >= ?", beginTime)
	}
	if endTime > 0 {
		query = query.Where("create_time <= ?", endTime)
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Order("id DESC").Limit(50000).Scan(&rows).Error; err != nil {
		core.Logf("recharge", "充值记录导出失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	userNames := hlpUserNameMap()
	c.Header("Content-Type", "text/csv; charset=utf-8")
	c.Header("Content-Disposition", `attachment; filename="充值记录导出.csv"`)
	w := csv.NewWriter(c.Writer)
	w.Write([]string{"\xEF\xBB\xBF" + "用户ID", "用户名", "类型", "充值金额(usdt)", "积分明细", "消费前积分", "消费后积分", "充值备注", "创建时间"})
	for _, r := range rows {
		w.Write([]string{
			fmt.Sprint(r["user_id"]),
			userNames[toInt(r["user_id"])],
			"充值",
			fmt.Sprint(r["money"]),
			fmt.Sprint(r["integral"]),
			fmt.Sprint(r["before_integral"]),
			fmt.Sprint(r["after_integral"]),
			fmt.Sprint(r["remark"]),
			time.Unix(toInt64(r["create_time"]), 0).Format("2006-01-02 15:04:05"),
		})
	}
	w.Flush()
}
