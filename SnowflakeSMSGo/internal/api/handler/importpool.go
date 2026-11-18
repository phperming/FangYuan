package handler

import (
	"fmt"
	"os"
	"path/filepath"
	"strings"
	"time"

	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
)

// ---------------------------------------------------------------------------
// 号码池管理（对齐 PHP ImportPool 控制器 + ImportPoolService）
// 号码按产品分表：import_pool_wa / import_pool_tg / import_pool_google / import_pool_gms
// ---------------------------------------------------------------------------

// poolProductList 号码池支持产品（对齐 BaseService::getPoolProductList）
var poolProductList = []struct {
	ID   int
	Name string
}{
	{1, "wa"},
	{2, "wa"},
	{5, "tg"},
	{6, "google"},
	{132, "gms"},
	{1861, "gms"},
	{1865, "wa"},
}

// poolRepeatProducts 统计时重复的产品，需剔除（对齐 BaseService::getRepeatProductList）
var poolRepeatProducts = map[int]bool{1: true, 1861: true, 1865: true}

// poolTableName 号码池表名（对齐 BaseService::getPoolTableName）
func poolTableName(productID int) string {
	for _, p := range poolProductList {
		if p.ID == productID {
			return "import_pool_" + p.Name
		}
	}
	return ""
}

// hlpCountryNameMap 国家编码 -> 名称（country.abbr -> name）
func hlpCountryNameMap() map[string]string {
	var rows []struct {
		Abbr string `gorm:"column:abbr"`
		Name string `gorm:"column:name"`
	}
	database.DB().Table("country").Select("abbr, name").Where("abbr IS NOT NULL").Scan(&rows)
	m := make(map[string]string, len(rows))
	for _, r := range rows {
		m[r.Abbr] = r.Name
	}
	return m
}

// ImportPoolPhoneList 号码池——号码列表（对齐 ImportPoolService::phoneList）
func ImportPoolPhoneList(c *gin.Context) {
	page, size := pageParams(c)
	countryCode := strings.TrimSpace(postOrQuery(c, "country_code"))
	statusStr := postOrQuery(c, "status")
	productID := postInt(c, "product_id", 2)

	table := poolTableName(productID)
	if table == "" {
		core.ReturnJson(c, -1, "产品不存在", nil)
		return
	}

	query := database.DB().Table(table)
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}
	if countryCode != "" {
		query = query.Where("country_code = ?", countryCode)
	}
	if statusStr != "" {
		query = query.Where("status = ?", toInt(statusStr))
	}

	var total int64
	if err := query.Count(&total).Error; err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Order("id DESC").Offset((page - 1) * size).Limit(size).
		Scan(&rows).Error; err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	userNames := hlpUserNameMap()
	for _, row := range rows {
		row["used1_name"] = userNames[toInt(row["used1"])]
		if toInt(row["used2"]) > 0 {
			row["used2_name"] = userNames[toInt(row["used2"])]
		} else {
			row["used2_name"] = ""
		}
		if toInt(row["used3"]) > 0 {
			row["used3_name"] = userNames[toInt(row["used3"])]
		} else {
			row["used3_name"] = ""
		}
		row["create_time"] = hlpDateTime(toInt64(row["create_time"]))
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// ImportPoolLogList 导入记录——列表（对齐 ImportPoolService::importLogList）
func ImportPoolLogList(c *gin.Context) {
	page, size := pageParams(c)

	query := database.DB().Table("import_pool_log").Where("status = 0")
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}

	var total int64
	if err := query.Count(&total).Error; err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Order("id DESC").Offset((page - 1) * size).Limit(size).
		Scan(&rows).Error; err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	userNames := hlpUserNameMap()
	for _, row := range rows {
		row["create_time"] = hlpDateTime(toInt64(row["create_time"]))
		row["username"] = userNames[toInt(row["user_id"])]
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// ImportPoolProductList 获取产品列表下拉（对齐 ImportPoolService::getProductList）
func ImportPoolProductList(c *gin.Context) {
	data := make([]map[string]interface{}, 0)
	for _, p := range poolProductList {
		if poolRepeatProducts[p.ID] {
			continue
		}
		data = append(data, map[string]interface{}{"id": p.ID, "name": p.Name})
	}
	core.ReturnJson(c, 0, "success", data)
}

// ImportPoolCountryStats 国家计数列表（对齐 ImportPoolService::countryStatsList）
func ImportPoolCountryStats(c *gin.Context) {
	page, size := pageParams(c)
	countryCode := strings.TrimSpace(postOrQuery(c, "country_code"))
	productID := postInt(c, "product_id", 2)

	table := poolTableName(productID)
	if table == "" {
		core.ReturnJson(c, -1, "产品不存在", nil)
		return
	}

	query := database.DB().Table(table).Where("status IN ?", []int{0, 1})
	if scope := hlpScopeUserIDs(c); scope != nil {
		query = query.Where("user_id IN ?", scope)
	}
	if countryCode != "" {
		query = query.Where("country_code = ?", countryCode)
	}

	var total int64
	if err := query.Group("country_code").Count(&total).Error; err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	rows := make([]map[string]interface{}, 0)
	if err := query.Select("country_code, COUNT(*) AS num").
		Group("country_code").Order("country_code ASC").
		Offset((page - 1) * size).Limit(size).Scan(&rows).Error; err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	countryNames := hlpCountryNameMap()
	for _, row := range rows {
		row["country_name"] = countryNames[hlpStr(row["country_code"])]
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// ImportPoolProductStats 产品计数列表（对齐 ImportPoolService::productStatsList）
func ImportPoolProductStats(c *gin.Context) {
	data := make([]map[string]interface{}, 0)
	for _, p := range poolProductList {
		if poolRepeatProducts[p.ID] {
			continue
		}
		var num int64
		database.DB().Table("import_pool_"+p.Name).
			Where("status IN ?", []int{0, 1}).Count(&num)
		data = append(data, map[string]interface{}{
			"product_id":   p.ID,
			"product_name": p.Name,
			"num":          num,
		})
	}
	// 对齐 PHP：total 为全部映射产品数（含重复）
	core.ReturnPage(c, 0, "success", data, int64(len(poolProductList)))
}

// ImportPoolImport 号码导入（对齐 ImportPoolService::import）
// 文件格式：手机号----接码链接，按手机号前 4~1 位前缀匹配国家
func ImportPoolImport(c *gin.Context) {
	productID := postInt(c, "product_id", 0)
	fileURL := strings.TrimSpace(postOrQuery(c, "file_url"))
	if fileURL == "" {
		core.ReturnJson(c, -1, "请先上传文件", nil)
		return
	}
	if productID == 0 {
		core.ReturnJson(c, -1, "请选择产品", nil)
		return
	}
	table := poolTableName(productID)
	if table == "" {
		core.ReturnJson(c, -1, "产品不存在", nil)
		return
	}
	// 防目录穿越：只允许 /storage/ 下的文件
	if !strings.HasPrefix(fileURL, "/storage/") || strings.Contains(fileURL, "..") {
		core.ReturnJson(c, -1, "文件路径不合法", nil)
		return
	}

	content, err := os.ReadFile(filepath.Join(".", "public", fileURL))
	if err != nil || len(content) == 0 {
		core.ReturnJson(c, -1, "文件为空", nil)
		return
	}

	userID := currentUserID(c)
	now := time.Now().Unix()

	// 国家前缀映射：ccode -> abbr（排除 CA/RU），特殊处理俄罗斯 79 开头
	var countryRows []struct {
		Abbr  string `gorm:"column:abbr"`
		Ccode string `gorm:"column:ccode"`
	}
	database.DB().Table("country").Select("abbr, ccode").
		Where("ccode IS NOT NULL AND ccode != ''").
		Where("abbr NOT IN ?", []string{"CA", "RU"}).Scan(&countryRows)
	countryMap := make(map[string]string, len(countryRows))
	for _, r := range countryRows {
		countryMap[r.Ccode] = r.Abbr
	}
	countryMap["79"] = "RU"

	// 先记录导入日志
	logRow := struct {
		ID         int64  `gorm:"column:id;primaryKey;autoIncrement"`
		UserID     int    `gorm:"column:user_id"`
		FileURL    string `gorm:"column:file_url"`
		ProductID  int    `gorm:"column:product_id"`
		CreateTime int64  `gorm:"column:create_time"`
	}{UserID: userID, FileURL: fileURL, ProductID: productID, CreateTime: now}
	if err := database.DB().Table("import_pool_log").Create(&logRow).Error; err != nil {
		core.ReturnJson(c, -1, "记录添加失败", nil)
		return
	}
	logID := logRow.ID

	totalNum, successNum := 0, 0
	failStr := ""

	for _, line := range strings.Split(string(content), "\n") {
		value := strings.TrimSpace(line)
		if value == "" {
			continue
		}
		totalNum++

		lineArr := strings.Split(value, "----")
		if len(lineArr) != 2 {
			failStr += value + "\n"
			continue
		}
		// 按前 4~1 位前缀匹配国家
		countryCode := ""
		phoneRaw := strings.TrimSpace(lineArr[0])
		for i := 4; i >= 1; i-- {
			if len(phoneRaw) < i {
				continue
			}
			if abbr, ok := countryMap[phoneRaw[:i]]; ok {
				countryCode = abbr
				break
			}
		}
		if countryCode == "" {
			failStr += value + "\n"
			continue
		}

		err := database.DB().Table(table).Create(map[string]interface{}{
			"log_id": logID, "user_id": userID, "country_code": countryCode,
			"phone": strings.Trim(phoneRaw, "+"), "code_url": lineArr[1], "create_time": now,
		}).Error
		if err != nil {
			// 手机号重复等原因
			failStr += value + "\n"
			continue
		}
		successNum++
	}

	update := map[string]interface{}{
		"total_num": totalNum, "success_num": successNum, "update_time": now,
	}
	if failStr != "" {
		// 失败文件：原路径去掉扩展名 + _fail.txt
		failURL := fileURL
		if idx := strings.LastIndex(failURL, "."); idx >= 0 {
			failURL = failURL[:idx]
		}
		failURL += "_fail.txt"
		failPath := filepath.Join(".", "public", failURL)
		if os.MkdirAll(filepath.Dir(failPath), 0o755) == nil {
			if os.WriteFile(failPath, []byte(failStr), 0o644) == nil {
				update["fail_url"] = failURL
			}
		}
	}
	database.DB().Table("import_pool_log").Where("id = ?", logID).Updates(update)

	core.ReturnJson(c, 0, fmt.Sprintf("导入号码%d个，其中成功%d个", totalNum, successNum), nil)
}

// ImportPoolDelPhone 删除号码池数据（对齐 ImportPoolService::delImportPhone）
func ImportPoolDelPhone(c *gin.Context) {
	id := postInt(c, "id", 0)
	if id == 0 {
		core.ReturnJson(c, -1, "参数错误", nil)
		return
	}

	var logRow struct {
		ProductID  int `gorm:"column:product_id"`
		SuccessNum int `gorm:"column:success_num"`
	}
	if err := database.DB().Table("import_pool_log").Select("product_id, success_num").
		Where("id = ?", id).Scan(&logRow).Error; err != nil || logRow.ProductID == 0 {
		core.ReturnJson(c, -1, "记录不存在", nil)
		return
	}
	table := poolTableName(logRow.ProductID)
	if table == "" {
		core.ReturnJson(c, -1, "产品不存在", nil)
		return
	}

	database.DB().Table("import_pool_log").Where("id = ?", id).
		Updates(map[string]interface{}{"status": 1, "update_time": time.Now().Unix()})
	res := database.DB().Table(table).Where("log_id = ?", id).Where("status = 0").Delete(nil)

	core.ReturnJson(c, 0, fmt.Sprintf("需要删除号码%d个，其中成功删除%d个", logRow.SuccessNum, res.RowsAffected), nil)
}
