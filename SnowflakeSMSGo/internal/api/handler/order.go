package handler

import (
	"encoding/csv"
	"fmt"
	"math"
	"net/http"
	"sort"
	"strconv"
	"strings"
	"time"

	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	"snowflake-sms/internal/model"
)

// ---------------------------------------------------------------------------
// hlp 前缀助手（本文件定义，供 order/recharge/task 共用）
// ---------------------------------------------------------------------------

// hlpIsAdmin 当前登录用户是否后台管理员（对齐 BaseService::getCurrentUser）
func hlpIsAdmin(c *gin.Context) bool {
	user, err := getUserByID(currentUserID(c))
	if err != nil {
		return false
	}
	return toInt(user["is_admin"]) == 1
}

// hlpChildIDs 名下所有用户ID（top_uid/p_uid，对齐 BaseService::getChildIdsByUserId）
// 无结果时返回 [-1]，使 IN 查询恒为空
func hlpChildIDs(userID int) []int {
	var ids []int
	database.DB().Table("user").Select("id").
		Where("top_uid = ? OR p_uid = ?", userID, userID).Scan(&ids)
	if len(ids) == 0 {
		return []int{-1}
	}
	return ids
}

// hlpScopeUserIDs 数据权限范围：管理员返回 nil（不加限制），非管理员返回名下用户ID
func hlpScopeUserIDs(c *gin.Context) []int {
	if hlpIsAdmin(c) {
		return nil
	}
	return hlpChildIDs(currentUserID(c))
}

// hlpUserIDsByName 用户名模糊查询用户ID（对齐 BaseService::getUserIdsByUserName）
func hlpUserIDsByName(name string) []int {
	var ids []int
	database.DB().Table("user").Select("id").
		Where("username LIKE ?", "%"+name+"%").Scan(&ids)
	if len(ids) == 0 {
		return []int{-1}
	}
	return ids
}

// hlpChannelIDsByName 渠道名称查询渠道ID（对齐 BaseService::getChannelIdsByChannelName）
// 注意：PHP 用的是 'like', $channelName（不带 %），即精确匹配
func hlpChannelIDsByName(name string) []int {
	var ids []int
	database.DB().Table("channel_config").Select("id").
		Where("name LIKE ?", name).Scan(&ids)
	if len(ids) == 0 {
		return []int{-1}
	}
	return ids
}

// hlpProductIDsByName 产品名称查询产品ID（对齐 BaseService::getProductIdsByProductName，同上精确匹配）
func hlpProductIDsByName(name string) []int {
	var ids []int
	database.DB().Table("products").Select("product_id").
		Where("name LIKE ?", name).Scan(&ids)
	if len(ids) == 0 {
		return []int{-1}
	}
	return ids
}

// hlpUserNameMap user.id -> username
func hlpUserNameMap() map[int]string {
	var rows []struct {
		ID       int    `gorm:"column:id"`
		Username string `gorm:"column:username"`
	}
	if err := database.DB().Table("user").Select("id, username").Scan(&rows).Error; err != nil {
		core.Logf("order", "查询用户映射失败: %v", err)
		return map[int]string{}
	}
	m := make(map[int]string, len(rows))
	for _, r := range rows {
		m[r.ID] = r.Username
	}
	return m
}

// hlpChannelNameMap channel_config.id -> name
func hlpChannelNameMap() map[int]string {
	var rows []struct {
		ID   int    `gorm:"column:id"`
		Name string `gorm:"column:name"`
	}
	if err := database.DB().Table("channel_config").Select("id, name").Scan(&rows).Error; err != nil {
		core.Logf("order", "查询渠道映射失败: %v", err)
		return map[int]string{}
	}
	m := make(map[int]string, len(rows))
	for _, r := range rows {
		m[r.ID] = r.Name
	}
	return m
}

// hlpProductNameMap products.product_id -> name
func hlpProductNameMap() map[int]string {
	var rows []struct {
		ProductID int    `gorm:"column:product_id"`
		Name      string `gorm:"column:name"`
	}
	if err := database.DB().Table("products").Select("product_id, name").Scan(&rows).Error; err != nil {
		core.Logf("order", "查询产品映射失败: %v", err)
		return map[int]string{}
	}
	m := make(map[int]string, len(rows))
	for _, r := range rows {
		m[r.ProductID] = r.Name
	}
	return m
}

// hlpMonthMarks 月份遍历（对齐 getMonthByInterval），返回 YYYYMM 降序；无结果时兜底返回 begin 所在月
func hlpMonthMarks(begin, end int64) []string {
	now := time.Now().Unix()
	if end > now {
		end = now
	}
	marks := make([]string, 0)
	if begin < end {
		cur := time.Unix(begin, 0)
		endT := time.Unix(end, 0)
		for !cur.After(endT) {
			m := cur.Format("200601")
			if m >= "202308" {
				marks = append(marks, m)
			}
			cur = time.Date(cur.Year(), cur.Month()+1, 1, 0, 0, 0, 0, cur.Location())
		}
	}
	if len(marks) == 0 {
		marks = append(marks, time.Unix(begin, 0).Format("200601"))
	}
	sort.Sort(sort.Reverse(sort.StringSlice(marks)))
	return marks
}

// hlpIsTableNotExist 分表不存在错误（对齐 engine.isTableNotExist）
func hlpIsTableNotExist(err error) bool {
	if err == nil {
		return false
	}
	return strings.Contains(err.Error(), "doesn't exist") || strings.Contains(err.Error(), "1146")
}

// hlpDayStart 当天 0 点时间戳
func hlpDayStart(ts int64) int64 {
	t := time.Unix(ts, 0)
	return time.Date(t.Year(), t.Month(), t.Day(), 0, 0, 0, 0, t.Location()).Unix()
}

// hlpYmd Ymd 格式（PHP date('Ymd')）
func hlpYmd(ts int64) string {
	return time.Unix(ts, 0).Format("20060102")
}

// hlpDate Y-m-d 格式
func hlpDate(ts int64) string {
	return time.Unix(ts, 0).Format("2006-01-02")
}

// hlpDateTime Y-m-d H:i:s 格式，0 返回空串（对齐 PHP date 行为）
func hlpDateTime(ts int64) string {
	if ts <= 0 {
		return ""
	}
	return time.Unix(ts, 0).Format("2006-01-02 15:04:05")
}

// hlpPct 百分比，对齐 PHP bcmul(bcdiv(part,total,4),100,2).'%'（截断而非四舍五入）
func hlpPct(part, total int64) string {
	if total <= 0 {
		return "0%"
	}
	q := math.Trunc(float64(part)/float64(total)*10000) / 10000
	p := math.Trunc(q*10000) / 100
	return strconv.FormatFloat(p, 'f', 2, 64) + "%"
}

// hlpNum 任意数值（含 []byte/string）转 int64
func hlpNum(v interface{}) int64 {
	switch t := v.(type) {
	case nil:
		return 0
	case []byte:
		n, _ := strconv.ParseInt(string(t), 10, 64)
		return n
	case string:
		n, _ := strconv.ParseInt(t, 10, 64)
		return n
	}
	return toInt64(v)
}

// hlpStr 任意值转字符串（处理 []byte）
func hlpStr(v interface{}) string {
	switch t := v.(type) {
	case nil:
		return ""
	case []byte:
		return string(t)
	case string:
		return t
	}
	return fmt.Sprint(v)
}

// hlpSourceTypeMap 资源方配置（对齐 BaseService::sourceTypeMap）
func hlpSourceTypeMap() map[int]string {
	return map[int]string{
		1:  "Y1Origin",
		2:  "GAGA",
		3:  "YH-New",
		4:  "YH",
		5:  "xiaonan",
		6:  "Bower",
		7:  "Tiger",
		8:  "xiaonan3",
		9:  "Luckabc",
		10: "Y1",
		11: "Custom",
		12: "SmsBnb",
		13: "Mwze167",
		14: "I18nvc",
		15: "Opnuhs",
		16: "Durianrcs",
		17: "DigGold",
		18: "S3",
	}
}

// hlpFillStatRatios 统一统计行：数字类型转换 + 三个比率（对齐 PHP 各 StatList 的数据组装）
// request_ratio=生成订单数/请求响应数；request_ok_ratio=响应请求数/请求数；success_ratio=成功订单数/生成订单数
func hlpFillStatRatios(row map[string]interface{}, withIntegral bool) {
	reqNum := hlpNum(row["request_num"])
	reqOK := hlpNum(row["request_ok_num"])
	orderNum := hlpNum(row["order_num"])
	successNum := hlpNum(row["success_num"])
	failNum := hlpNum(row["fail_num"])
	row["request_num"] = reqNum
	row["request_ok_num"] = reqOK
	row["order_num"] = orderNum
	row["success_num"] = successNum
	row["fail_num"] = failNum
	row["request_ratio"] = hlpPct(orderNum, reqOK)
	row["request_ok_ratio"] = hlpPct(reqOK, reqNum)
	row["success_ratio"] = hlpPct(successNum, orderNum)
	if withIntegral {
		row["total_integral"] = hlpNum(row["total_integral"])
	}
}

// ---------------------------------------------------------------------------
// 订单管理
// ---------------------------------------------------------------------------

// productCountryStatQuery 项目国家统计：应用过滤后查出全部分组行（period DESC）
func productCountryStatQuery(c *gin.Context) ([]map[string]interface{}, error) {
	username := strings.TrimSpace(postOrQuery(c, "username"))
	channelname := strings.TrimSpace(postOrQuery(c, "channelname"))
	productID := postInt(c, "product_id", 0)
	countryCode := strings.TrimSpace(postOrQuery(c, "country_code"))
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)
	typ := postInt(c, "type", 1)

	query := database.DB().Table("order_aa_stat")
	if typ != 1 {
		// 只获取 AA（混合国家）数据
		query = database.DB().Table("order_stat").Where("country_code = 'AA'")
	}
	if username != "" {
		query = query.Where("user_id IN ?", hlpUserIDsByName(username))
	}
	if channelname != "" {
		query = query.Where("channel_id IN ?", hlpChannelIDsByName(channelname))
	}
	if productID > 0 {
		query = query.Where("product_id = ?", productID)
	}
	if countryCode != "" {
		query = query.Where("country_code = ?", countryCode)
	}
	if beginTime > 0 {
		query = query.Where("period >= ?", hlpYmd(beginTime))
	}
	if endTime > 0 {
		query = query.Where("period <= ?", hlpYmd(endTime))
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}

	sel := "period, user_id, product_id, channel_id, country_code, " +
		"SUM(request_num) AS request_num, SUM(request_error_num) AS request_error_num, SUM(request_ok_num) AS request_ok_num, " +
		"SUM(order_num) AS order_num, SUM(success_num) AS success_num, SUM(fail_num) AS fail_num"
	group := "period, user_id, product_id, channel_id, country_code"

	rows := make([]map[string]interface{}, 0)
	if err := query.Select(sel).Group(group).Order("period DESC").Scan(&rows).Error; err != nil {
		return nil, err
	}

	userNames := hlpUserNameMap()
	channelNames := hlpChannelNameMap()
	productNames := hlpProductNameMap()
	countryNames := hlpCountryNameMap()
	for _, row := range rows {
		row["period"] = hlpStr(row["period"])
		row["username"] = userNames[toInt(row["user_id"])]
		row["channelname"] = channelNames[toInt(row["channel_id"])]
		row["productname"] = productNames[toInt(row["product_id"])]
		row["country_name"] = countryNames[hlpStr(row["country_code"])]
		hlpFillStatRatios(row, false)
	}
	return rows, nil
}

// ProductCountryStatList 订单管理-项目国家统计列表（对齐 OrderService::productCountryStatList）
// type=1 实际国家数据（order_aa_stat 按日期+用户+产品+渠道+国家聚合）；type=2 混合国家（order_stat 且 country_code='AA'）
func ProductCountryStatList(c *gin.Context) {
	page, size := pageParams(c)
	rows, err := productCountryStatQuery(c)
	if err != nil {
		core.Logf("order", "项目国家统计列表失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	total := int64(len(rows))
	start := (page - 1) * size
	if start > len(rows) {
		start = len(rows)
	}
	end := start + size
	if end > len(rows) {
		end = len(rows)
	}
	core.ReturnPage(c, 0, "success", rows[start:end], total)
}

// ProductCountryStatListExport 项目国家统计列表-导出 CSV（对齐 OrderService::productCountryStatListExport）
func ProductCountryStatListExport(c *gin.Context) {
	rows, err := productCountryStatQuery(c)
	if err != nil {
		core.Logf("order", "项目国家统计导出失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	title := []string{"日期", "客户名称", "产品名称", "渠道名称", "国家编码", "国家",
		"请求数", "响应请求数", "响应请求率", "生成订单数", "成功订单数", "未成功订单数", "获码成功率", "请求成功率"}
	var buf strings.Builder
	buf.WriteString("\xEF\xBB\xBF") // UTF-8 BOM，Excel 打开中文不乱码
	buf.WriteString(strings.Join(title, ",") + "\n")
	for _, r := range rows {
		buf.WriteString(strings.Join([]string{
			hlpStr(r["period"]), hlpStr(r["username"]), hlpStr(r["productname"]), hlpStr(r["channelname"]),
			hlpStr(r["country_code"]), hlpStr(r["country_name"]),
			fmt.Sprintf("%d", hlpNum(r["request_num"])), fmt.Sprintf("%d", hlpNum(r["request_ok_num"])),
			hlpStr(r["request_ok_ratio"]), fmt.Sprintf("%d", hlpNum(r["order_num"])),
			fmt.Sprintf("%d", hlpNum(r["success_num"])), fmt.Sprintf("%d", hlpNum(r["fail_num"])),
			hlpStr(r["success_ratio"]), hlpStr(r["request_ratio"]),
		}, ",") + "\n")
	}
	c.Header("Content-Type", "text/csv; charset=utf-8")
	c.Header("Content-Disposition", `attachment; filename="记录导出.csv"`)
	c.String(http.StatusOK, buf.String())
}

// OrderStatHourChart 订单管理-渠道放量统计-生成订单数分析图表（对齐 OrderService::orderStatHourChart）
func OrderStatHourChart(c *gin.Context) {
	orderStatHourChartData(c, "order_num")
}

// OrderStatRequestNumChart 订单管理-渠道放量统计-请求响应数分析图表（对齐 OrderService::orderStatRequestNumChart）
func OrderStatRequestNumChart(c *gin.Context) {
	orderStatHourChartData(c, "request_ok_num")
}

// orderStatHourChartData 小时图表公共逻辑：取当天/昨天/7天前三天，按 period 聚合 sumField，补齐 24 小时刻度
func orderStatHourChartData(c *gin.Context, sumField string) {
	// 仅管理员可见（对齐 PHP）
	if !hlpIsAdmin(c) {
		core.ReturnJson(c, 0, "success", []interface{}{})
		return
	}
	sourceType := postInt(c, "source_type", 0)
	productID := postInt(c, "product_id", 0)
	searchDay := strings.TrimSpace(postOrQuery(c, "day"))

	dayTime := time.Now()
	if searchDay != "" {
		t, err := time.ParseInLocation("2006-01-02", searchDay, time.Local)
		if err != nil {
			core.ReturnJson(c, -1, "日期格式错误，应为 Y-m-d", nil)
			return
		}
		dayTime = t
	}
	statDays := []string{
		dayTime.AddDate(0, 0, -7).Format("20060102"),
		dayTime.AddDate(0, 0, -1).Format("20060102"),
		dayTime.Format("20060102"),
	}

	query := database.DB().Table("order_stat_hour").Where("day IN ?", statDays)
	if productID > 0 {
		query = query.Where("product_id = ?", productID)
	}
	if sourceType > 0 {
		query = query.Where("source_type = ?", sourceType)
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Select("period, SUM(" + sumField + ") AS num").Group("period").Scan(&rows).Error; err != nil {
		// 表不存在时按空数据处理
		if !hlpIsTableNotExist(err) {
			core.Logf("order", "小时图表统计失败: %v", err)
			core.ReturnJson(c, -1, err.Error(), nil)
			return
		}
		rows = rows[:0]
	}
	dataMap := make(map[string]int64, len(rows))
	for _, r := range rows {
		dataMap[hlpStr(r["period"])] = hlpNum(r["num"])
	}

	hourArr := make([]string, 0, 24)
	for h := 0; h <= 23; h++ {
		hourArr = append(hourArr, fmt.Sprintf("%02d", h))
	}
	numData := gin.H{}
	showDays := make([]string, 0, len(statDays))
	for _, d := range statDays {
		vals := make([]int64, 0, 24)
		for _, h := range hourArr {
			vals = append(vals, dataMap[d+h])
		}
		numData[d] = vals
		t, _ := time.ParseInLocation("20060102", d, time.Local)
		showDays = append(showDays, t.Format("2006-01-02"))
	}
	core.ReturnJson(c, 0, "success", gin.H{
		"dayData":  showDays,
		"hourData": hourArr,
		"numData":  numData,
	})
}

// OrderList 订单管理-订单列表（分月表 order_YYYYMM）
// 对齐 OrderService::orderList：时间跨度跨月时默认查当天；积分扣减退回部分；状态>=2 清空前后积分
func OrderList(c *gin.Context) {
	page, size := pageParams(c)
	username := strings.TrimSpace(postOrQuery(c, "username"))
	channelname := strings.TrimSpace(postOrQuery(c, "channelname"))
	productname := postOrQuery(c, "productname")
	productid := postInt(c, "productid", 0)
	productID := postInt(c, "product_id", 0)
	channelID := postInt(c, "channel_id", 0)
	userID := postInt(c, "user_id", 0)
	sourceType := postInt(c, "source_type", 0)
	taskID := postOrQuery(c, "task_id")
	phone := postOrQuery(c, "phone")
	status := postOrQuery(c, "status")
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	tableMark := time.Now().Format("200601")
	if beginTime > 0 && endTime > 0 {
		marks := hlpMonthMarks(beginTime, endTime)
		if len(marks) > 1 {
			// 时间跨度跨月，默认查询最新一天的数据（对齐 PHP 行为）
			endTime = time.Now().Unix()
			beginTime = hlpDayStart(endTime)
			marks = hlpMonthMarks(beginTime, endTime)
		}
		tableMark = marks[0]
	}

	query := database.DB().Table("order_" + tableMark)
	if beginTime > 0 {
		query = query.Where("create_time >= ?", beginTime)
	}
	if endTime > 0 {
		query = query.Where("create_time <= ?", endTime)
	}
	if taskID != "" {
		query = query.Where("task_id = ?", taskID)
	}
	if phone != "" {
		query = query.Where("phone = ?", phone)
	}
	if userID > 0 {
		query = query.Where("user_id = ?", userID)
	}
	if username != "" {
		query = query.Where("user_id IN ?", hlpUserIDsByName(username))
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}
	if channelname != "" {
		query = query.Where("channel_id IN ?", hlpChannelIDsByName(channelname))
	}
	if channelID > 0 {
		query = query.Where("channel_id = ?", channelID)
	}
	if productname != "" {
		query = query.Where("product_id IN ?", hlpProductIDsByName(productname))
	}
	if productid > 0 {
		query = query.Where("product_id = ?", productid)
	}
	if productID > 0 {
		query = query.Where("product_id = ?", productID)
	}
	if sourceType > 0 {
		query = query.Where("source_type = ?", sourceType)
	}
	if status != "" {
		query = query.Where("status = ?", toInt(status))
	}

	var total int64
	if err := query.Count(&total).Error; err != nil {
		if hlpIsTableNotExist(err) {
			core.ReturnPage(c, 0, "success", []interface{}{}, 0)
			return
		}
		core.Logf("order", "订单列表统计失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	// 对齐 PHP 2024.3.21 优化：不满一页或最后一页按 create_time 排序，否则按 id 排序
	orderCol := "create_time DESC"
	if total >= int64(size) {
		totalPage := (total + int64(size) - 1) / int64(size)
		if int64(page) < totalPage {
			orderCol = "id DESC"
		}
	}
	var orders []model.Order
	err := query.Order(orderCol).Offset((page - 1) * size).Limit(size).Find(&orders).Error
	if err != nil && !hlpIsTableNotExist(err) {
		core.Logf("order", "订单列表查询失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	userNames := hlpUserNameMap()
	channelNames := hlpChannelNameMap()
	productNames := hlpProductNameMap()

	list := make([]map[string]interface{}, 0, len(orders))
	for _, o := range orders {
		before, after := o.BeforeIntegral, o.AfterIntegral
		if o.Status >= 2 {
			before, after = 0, 0
		}
		countryCode := o.CountryCode
		if o.RealCountryCode != "" {
			countryCode = o.RealCountryCode
		}
		list = append(list, map[string]interface{}{
			"id":              o.ID,
			"task_id":         o.TaskID,
			"source_task_id":  o.SourceTaskID,
			"user_id":         o.UserID,
			"product_id":      o.ProductID,
			"channel_id":      o.ChannelID,
			"country_code":    countryCode,
			"phone":           o.Phone,
			"phone_code":      o.PhoneCode,
			"callback":        o.Callback,
			"integral":        o.Integral - o.ReturnIntegral, // 积分要减去已经退回的
			"return_integral": o.ReturnIntegral,
			"before_integral": before,
			"after_integral":  after,
			"source_type":     o.SourceType,
			"status":          o.Status,
			"create_time":     hlpDateTime(o.CreateTime),
			"update_time":     o.UpdateTime,
			"is_expired":      o.IsExpired,
			"username":        userNames[o.UserID],
			"channelname":     channelNames[o.ChannelID],
			"productname":     productNames[o.ProductID],
		})
	}
	core.ReturnPage(c, 0, "success", list, total)
}

// OrderStatList 订单管理-订单统计列表（order_stat 按 用户+产品+渠道 聚合）
func OrderStatList(c *gin.Context) {
	page, size := pageParams(c)
	username := strings.TrimSpace(postOrQuery(c, "username"))
	productname := strings.TrimSpace(postOrQuery(c, "productname"))
	channelname := strings.TrimSpace(postOrQuery(c, "channelname"))
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	query := database.DB().Table("order_stat")
	if username != "" {
		query = query.Where("user_id IN ?", hlpUserIDsByName(username))
	}
	if productname != "" {
		query = query.Where("product_id IN ?", hlpProductIDsByName(productname))
	}
	if channelname != "" {
		query = query.Where("channel_id IN ?", hlpChannelIDsByName(channelname))
	}
	if beginTime > 0 {
		query = query.Where("period >= ?", hlpYmd(beginTime))
	}
	if endTime > 0 {
		query = query.Where("period <= ?", hlpYmd(endTime))
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}

	sel := "period, user_id, product_id, channel_id, " +
		"SUM(request_num) AS request_num, SUM(request_error_num) AS request_error_num, SUM(request_ok_num) AS request_ok_num, " +
		"SUM(order_num) AS order_num, SUM(success_num) AS success_num, SUM(fail_num) AS fail_num, SUM(total_integral) AS total_integral"
	group := "period, user_id, product_id, channel_id"

	var total int64
	if err := query.Select(sel).Group(group).Count(&total).Error; err != nil {
		core.Logf("order", "订单统计总数失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Select(sel).Group(group).
		Order("period DESC").Offset((page - 1) * size).Limit(size).
		Scan(&rows).Error; err != nil {
		core.Logf("order", "订单统计列表失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	userNames := hlpUserNameMap()
	channelNames := hlpChannelNameMap()
	productNames := hlpProductNameMap()

	for _, row := range rows {
		row["period"] = hlpStr(row["period"])
		row["username"] = userNames[toInt(row["user_id"])]
		row["productname"] = productNames[toInt(row["product_id"])]
		row["channelname"] = channelNames[toInt(row["channel_id"])]
		hlpFillStatRatios(row, true)
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// ChannelStatList 订单管理-渠道统计列表（order_stat 按 日期+渠道 聚合）
func ChannelStatList(c *gin.Context) {
	page, size := pageParams(c)
	channelname := strings.TrimSpace(postOrQuery(c, "channelname"))
	productID := postInt(c, "product_id", 0)
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	query := database.DB().Table("order_stat")
	if channelname != "" {
		query = query.Where("channel_id IN ?", hlpChannelIDsByName(channelname))
	}
	if productID > 0 {
		query = query.Where("product_id = ?", productID)
	}
	if beginTime > 0 {
		query = query.Where("period >= ?", hlpYmd(beginTime))
	}
	if endTime > 0 {
		query = query.Where("period <= ?", hlpYmd(endTime))
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}

	sel := "period, channel_id, " +
		"SUM(request_num) AS request_num, SUM(request_error_num) AS request_error_num, SUM(request_ok_num) AS request_ok_num, " +
		"SUM(order_num) AS order_num, SUM(success_num) AS success_num, SUM(fail_num) AS fail_num"
	group := "period, channel_id"

	var total int64
	if err := query.Select(sel).Group(group).Count(&total).Error; err != nil {
		core.Logf("order", "渠道统计总数失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Select(sel).Group(group).
		Order("period DESC").Offset((page - 1) * size).Limit(size).
		Scan(&rows).Error; err != nil {
		core.Logf("order", "渠道统计列表失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	channelNames := hlpChannelNameMap()

	for _, row := range rows {
		row["period"] = hlpStr(row["period"])
		row["channelname"] = channelNames[toInt(row["channel_id"])]
		hlpFillStatRatios(row, false)
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// GetUsedProductList 订单管理-获取正在使用的产品（近一个月 order_stat 中出现的产品）
func GetUsedProductList(c *gin.Context) {
	beginPeriod := hlpYmd(time.Now().AddDate(0, -1, 0).Unix())

	rows := make([]map[string]interface{}, 0)
	if err := database.DB().Table("order_stat").
		Select("product_id").
		Where("period >= ?", beginPeriod).
		Group("product_id").
		Scan(&rows).Error; err != nil {
		core.Logf("order", "使用中的产品查询失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	productNames := hlpProductNameMap()
	list := make([]map[string]interface{}, 0, len(rows))
	for _, row := range rows {
		pid := toInt(row["product_id"])
		list = append(list, map[string]interface{}{
			"product_id":  pid,
			"productname": productNames[pid],
		})
	}
	core.ReturnJson(c, 0, "success", list)
}

// OrderStatSourceType 订单管理-渠道放量统计-渠道来源统计列表（order_stat 按资源方聚合）
// channel_id=-1 按 日期+产品+资源方 聚合；0 按渠道明细聚合；>0 指定渠道
func OrderStatSourceType(c *gin.Context) {
	// 列表权限，管理员才能看
	if !hlpIsAdmin(c) {
		core.ReturnJson(c, 0, "success", []interface{}{})
		return
	}

	page, size := pageParams(c)
	sourceType := postInt(c, "source_type", 0)
	productID := postInt(c, "product_id", 0)
	channelID := postInt(c, "channel_id", -1)
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	// 时间没传，默认7天（前一天往前推）
	if beginTime == 0 || endTime == 0 {
		now := time.Now()
		beginTime = now.AddDate(0, 0, -7).Unix()
		endTime = now.AddDate(0, 0, -1).Unix()
	}

	query := database.DB().Table("order_stat").
		Where("period >= ? AND period <= ?", hlpYmd(beginTime), hlpYmd(endTime))
	if productID > 0 {
		query = query.Where("product_id = ?", productID)
	}
	if channelID > 0 {
		query = query.Where("channel_id = ?", channelID)
	}
	if sourceType > 0 {
		query = query.Where("source_type = ?", sourceType)
	}

	sumCols := "SUM(request_num) AS request_num, SUM(request_error_num) AS request_error_num, SUM(request_ok_num) AS request_ok_num, " +
		"SUM(order_num) AS order_num, SUM(success_num) AS success_num, SUM(fail_num) AS fail_num, SUM(total_integral) AS total_integral"
	var sel, group string
	if channelID == -1 {
		// 数据按资源方分类，渠道ID置 0
		sel = "period, product_id, source_type, 0 AS channel_id, " + sumCols
		group = "period, product_id, source_type"
	} else {
		// 数据按渠道分类
		sel = "period, product_id, source_type, channel_id, " + sumCols
		group = "period, product_id, source_type, channel_id"
	}

	var total int64
	if err := query.Select(sel).Group(group).Count(&total).Error; err != nil {
		core.Logf("order", "资源方统计总数失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Select(sel).Group(group).
		Order("period DESC").Offset((page - 1) * size).Limit(size).
		Scan(&rows).Error; err != nil {
		core.Logf("order", "资源方统计列表失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	sourceNames := hlpSourceTypeMap()
	productNames := hlpProductNameMap()
	channelNames := hlpChannelNameMap()

	for _, row := range rows {
		row["period"] = hlpStr(row["period"])
		st := toInt(row["source_type"])
		sourcename, ok := sourceNames[st]
		if !ok {
			sourcename = "-"
		}
		row["sourcename"] = sourcename
		row["productname"] = productNames[toInt(row["product_id"])]
		row["channelname"] = channelNames[toInt(row["channel_id"])]
		hlpFillStatRatios(row, true)
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// OrderStatListExport 订单统计列表-导出 CSV（对齐 OrderService::orderStatListExport，15 列）
func OrderStatListExport(c *gin.Context) {
	username := strings.TrimSpace(postOrQuery(c, "username"))
	productname := strings.TrimSpace(postOrQuery(c, "productname"))
	channelname := strings.TrimSpace(postOrQuery(c, "channelname"))
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	query := database.DB().Table("order_stat")
	if username != "" {
		query = query.Where("user_id IN ?", hlpUserIDsByName(username))
	}
	if productname != "" {
		query = query.Where("product_id IN ?", hlpProductIDsByName(productname))
	}
	if channelname != "" {
		query = query.Where("channel_id IN ?", hlpChannelIDsByName(channelname))
	}
	if beginTime > 0 {
		query = query.Where("period >= ?", hlpYmd(beginTime))
	}
	if endTime > 0 {
		query = query.Where("period <= ?", hlpYmd(endTime))
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}

	sel := "period, user_id, product_id, channel_id, " +
		"SUM(request_num) AS request_num, SUM(request_error_num) AS request_error_num, SUM(request_ok_num) AS request_ok_num, " +
		"SUM(order_num) AS order_num, SUM(success_num) AS success_num, SUM(fail_num) AS fail_num, SUM(total_integral) AS total_integral"
	rows := make([]map[string]interface{}, 0)
	if err := query.Select(sel).Group("period, user_id, product_id, channel_id").
		Order("period DESC").Limit(100000).Scan(&rows).Error; err != nil {
		core.Logf("order", "订单统计导出失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	userNames := hlpUserNameMap()
	channelNames := hlpChannelNameMap()
	productNames := hlpProductNameMap()
	for _, row := range rows {
		row["period"] = hlpStr(row["period"])
		row["username"] = userNames[toInt(row["user_id"])]
		row["productname"] = productNames[toInt(row["product_id"])]
		row["channelname"] = channelNames[toInt(row["channel_id"])]
		hlpFillStatRatios(row, true)
	}

	c.Header("Content-Type", "text/csv; charset=utf-8")
	c.Header("Content-Disposition", `attachment; filename="订单统计导出.csv"`)
	w := csv.NewWriter(c.Writer)
	w.Write([]string{"\xEF\xBB\xBF" + "日期", "客户ID", "客户名称", "产品ID", "产品名称", "渠道名称",
		"请求数", "响应请求数", "响应请求率", "生成订单数", "成功订单数", "未成功订单数", "获码成功率", "请求成功率", "消费积分"})
	for _, r := range rows {
		w.Write([]string{
			hlpStr(r["period"]), fmt.Sprint(r["user_id"]), hlpStr(r["username"]),
			fmt.Sprint(r["product_id"]), hlpStr(r["productname"]), hlpStr(r["channelname"]),
			fmt.Sprint(hlpNum(r["request_num"])), fmt.Sprint(hlpNum(r["request_ok_num"])), hlpStr(r["request_ok_ratio"]),
			fmt.Sprint(hlpNum(r["order_num"])), fmt.Sprint(hlpNum(r["success_num"])), fmt.Sprint(hlpNum(r["fail_num"])),
			hlpStr(r["success_ratio"]), hlpStr(r["request_ratio"]), fmt.Sprint(hlpNum(r["total_integral"])),
		})
	}
	w.Flush()
}

// ChannelStatListExport 渠道统计列表-导出 CSV（对齐 OrderService::channelStatListExport，10 列）
func ChannelStatListExport(c *gin.Context) {
	channelname := strings.TrimSpace(postOrQuery(c, "channelname"))
	productID := postInt(c, "product_id", 0)
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	query := database.DB().Table("order_stat")
	if channelname != "" {
		query = query.Where("channel_id IN ?", hlpChannelIDsByName(channelname))
	}
	if productID > 0 {
		query = query.Where("product_id = ?", productID)
	}
	if beginTime > 0 {
		query = query.Where("period >= ?", hlpYmd(beginTime))
	}
	if endTime > 0 {
		query = query.Where("period <= ?", hlpYmd(endTime))
	}
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}

	sel := "period, channel_id, " +
		"SUM(request_num) AS request_num, SUM(request_error_num) AS request_error_num, SUM(request_ok_num) AS request_ok_num, " +
		"SUM(order_num) AS order_num, SUM(success_num) AS success_num, SUM(fail_num) AS fail_num"
	rows := make([]map[string]interface{}, 0)
	if err := query.Select(sel).Group("period, channel_id").
		Order("period DESC").Limit(100000).Scan(&rows).Error; err != nil {
		core.Logf("order", "渠道统计导出失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	channelNames := hlpChannelNameMap()
	for _, row := range rows {
		row["period"] = hlpStr(row["period"])
		row["channelname"] = channelNames[toInt(row["channel_id"])]
		hlpFillStatRatios(row, false)
	}

	c.Header("Content-Type", "text/csv; charset=utf-8")
	c.Header("Content-Disposition", `attachment; filename="渠道统计导出.csv"`)
	w := csv.NewWriter(c.Writer)
	w.Write([]string{"\xEF\xBB\xBF" + "日期", "渠道名称", "请求数", "响应请求数", "响应请求率",
		"生成订单数", "成功订单数", "未成功订单数", "获码成功率", "请求成功率"})
	for _, r := range rows {
		w.Write([]string{
			hlpStr(r["period"]), hlpStr(r["channelname"]),
			fmt.Sprint(hlpNum(r["request_num"])), fmt.Sprint(hlpNum(r["request_ok_num"])), hlpStr(r["request_ok_ratio"]),
			fmt.Sprint(hlpNum(r["order_num"])), fmt.Sprint(hlpNum(r["success_num"])), fmt.Sprint(hlpNum(r["fail_num"])),
			hlpStr(r["success_ratio"]), hlpStr(r["request_ratio"]),
		})
	}
	w.Flush()
}
