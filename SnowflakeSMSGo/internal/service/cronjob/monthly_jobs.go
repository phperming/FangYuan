package cronjob

import (
	"archive/zip"
	"context"
	"crypto/md5"
	"encoding/json"
	"fmt"
	"net/url"
	"os"
	"path/filepath"
	"strings"
	"sync"
	"time"

	"snowflake-sms/internal/config"
	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	"snowflake-sms/internal/httpx"
	"snowflake-sms/internal/model"
	"snowflake-sms/internal/service/ordersvc"
	"snowflake-sms/internal/service/poller"
)

// ---------------------------------------------------------------------------
// 过期订单修复（对齐 PHP ExpireOrderService + crontab expireOrderRepair，每20分钟）
// 窗口 [now-86400, now-600]，把高频过期任务漏掉的 status=0 订单补过期
// ---------------------------------------------------------------------------

func expireOrderRepair(ctx context.Context) (foundNum, successNum, failNum int, errMsg string) {
	now := time.Now().Unix()
	end := now - 600
	begin := now - 86400
	period := int64(config.C().Expire.OrderExpireSeconds)
	if period <= 0 {
		period = 360
	}
	sources := []int{1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18}
	orders, err := poller.QueryCronOrders(begin, end, sources)
	if err != nil {
		return 0, 0, 0, "查询订单失败: " + err.Error()
	}
	// 漏码兜底：过期修复同样先查取码留痕，已取到码的按完成补结算，不盲目过期
	taskIDs := make([]string, 0, len(orders))
	for i := range orders {
		taskIDs = append(taskIDs, orders[i].TaskID)
	}
	recovered := poller.RecoveredCodes(taskIDs)
	for i := range orders {
		o := orders[i]
		// 未到失效期跳过（对齐 PHP：create_time + period_valid > now）
		if o.CreateTime+period > now {
			continue
		}
		foundNum++
		apiParam := ordersvc.ApiParam{
			TaskStatus: 2, // 过期
			Vcode:      "",
			IsExpired:  0,
		}
		if rec, ok := recovered[o.TaskID]; ok {
			apiParam = ordersvc.ApiParam{
				TaskStatus: 1,
				Vcode:      rec.Vcode,
				Imsi:       rec.Imsi,
				IsExpired:  1,
			}
		}
		ok, msg := ordersvc.HandleOrder(&o, apiParam, true)
		if ok {
			successNum++
			if apiParam.TaskStatus == 1 {
				core.Logf("expire", "过期修复补回验证码，source_task_id: %s, task_id: %s, vcode: %s", o.SourceTaskID, o.TaskID, apiParam.Vcode)
			}
		} else {
			failNum++
			_ = msg
		}
	}
	return foundNum, successNum, failNum, ""
}

// ---------------------------------------------------------------------------
// 清理日志文件（对齐 PHP DelLogFileService，每天一次）
// 根目录下文件直接删除；YYYYMMDD 目录保留近30天；YYYYMM 目录仅保留当月；非日期目录不进入
// ---------------------------------------------------------------------------

// logCleanRoots 清理根目录（含原 PHP 目录与 Go 版目录，不存在自动跳过）
var logCleanRoots = []string{
	"/home/wwwroot/FangYuan/GinAdmin/log",
	"/home/wwwroot/FangYuan/GinAdmin/public/log",
	"/home/wwwroot/FangYuan/ApiServer/log",
}

func delLogFile(ctx context.Context) (int, int, int, string) {
	beforeDate := time.Now().AddDate(0, 0, -30).Format("20060102")
	beforeMonth := time.Now().Format("200601")
	deleted := 0
	for _, root := range logCleanRoots {
		deleted += cleanLogDir(root, beforeDate, beforeMonth, true)
	}
	return deleted, deleted, 0, ""
}

// cleanLogDir 递归清理，isRoot= true 时该目录本身不删除
func cleanLogDir(dir, beforeDate, beforeMonth string, isRoot bool) int {
	deleted := 0
	entries, err := os.ReadDir(dir)
	if err != nil {
		return 0
	}
	for _, e := range entries {
		name := e.Name()
		full := filepath.Join(dir, name)
		if !e.IsDir() {
			if os.Remove(full) == nil {
				deleted++
			}
			continue
		}
		// 目录：仅日期命名且过期才进入
		isDel := false
		if len(name) == 8 && isAllDigits(name) && name < beforeDate {
			isDel = true
		}
		if len(name) == 6 && isAllDigits(name) && name < beforeMonth {
			isDel = true
		}
		if !isDel {
			continue
		}
		deleted += cleanLogDir(full, beforeDate, beforeMonth, false)
		if !isRoot {
			// 目录清空后移除（非空会报错，与 PHP rmdir 告警一致，忽略）
			os.Remove(full)
		}
	}
	return deleted
}

func isAllDigits(s string) bool {
	for _, c := range s {
		if c < '0' || c > '9' {
			return false
		}
	}
	return true
}

// ---------------------------------------------------------------------------
// 渠道余额月报表（对齐 PHP SwooleChannelScoreReportService）
// 查全部启用渠道余额 -> 生成 xlsx -> public/storage -> 写 channel_score_report
// 任务自身判断"明天是否跨月"，仅月末真正生成
// ---------------------------------------------------------------------------

var sourceTypeNameMap = map[int]string{
	1: "Y1Origin", 2: "GAGA", 3: "YH-New", 4: "YH", 5: "xiaonan", 6: "Bower",
	7: "Tiger", 8: "xiaonan3", 9: "Luckabc", 10: "Y1", 11: "Custom", 12: "SmsBnb",
	13: "Mwze167", 14: "I18nvc", 15: "Opnuhs", 16: "Durianrcs", 17: "DigGold", 18: "S3",
}

type scoreChannel struct {
	ID         int    `gorm:"column:id"`
	Name       string `gorm:"column:name"`
	Channel    string `gorm:"column:channel"`
	SecretKey  string `gorm:"column:secretkey"`
	SourceType int    `gorm:"column:source_type"`
	Currency   string `gorm:"column:currency"`
	Remark     string `gorm:"column:remark"`
}

type scoreResult struct {
	Score int64
	Dsp   string
}

func channelScoreReport(ctx context.Context) (int, int, int, string) {
	// 仅月末生成（明天跨月才执行，对齐 crontab 的 [ "$(date +%m -d tomorrow)" != "$(date +%m)" ]）
	now := time.Now()
	if now.AddDate(0, 0, 1).Month() == now.Month() {
		return 0, 0, 0, ""
	}

	var channels []scoreChannel
	database.DB().Table("channel_config a").
		Select("a.id, a.name, a.channel, a.secretkey, a.source_type, a.currency, a.remark").
		Where("a.status = 1").
		Scan(&channels)
	if len(channels) == 0 {
		return 0, 0, 0, "无启用渠道"
	}

	// 并发查询各渠道余额
	results := make([]scoreResult, len(channels))
	var wg sync.WaitGroup
	for i := range channels {
		wg.Add(1)
		go func(idx int) {
			defer wg.Done()
			results[idx] = queryChannelScore(ctx, channels[idx])
		}(i)
	}
	wg.Wait()

	// 组表：渠道名称/ID/渠道号/秘钥/来源/余额/备注/截止时间/渠道备注
	header := []string{"渠道名称", "渠道ID", "渠道号", "秘钥", "渠道来源", "余额", "查询备注", "截止时间", "渠道备注"}
	rows := make([][]string, 0, len(channels))
	deadline := time.Now().Format("2006-01-02 15:04:05")
	for i, ch := range channels {
		currency := ch.Currency
		if currency == "" {
			currency = "积分"
		}
		rows = append(rows, []string{
			ch.Name, fmt.Sprint(ch.ID), ch.Channel, ch.SecretKey,
			sourceTypeNameMap[ch.SourceType],
			fmt.Sprintf("%d%s", results[i].Score, currency),
			results[i].Dsp, deadline, ch.Remark,
		})
	}

	// 写文件：public/storage/{Ymd}/{md5uniq}/{file_name}.xlsx
	day := now.Format("2006-01-02")
	fileName := fmt.Sprintf("%s_%d", day, now.Unix())
	relDir := fmt.Sprintf("/storage/%s/%x", now.Format("20060102"), md5.Sum([]byte(fmt.Sprintf("%d", now.UnixNano()))))
	absDir := filepath.Join(".", "public", relDir)
	if err := os.MkdirAll(absDir, 0o755); err != nil {
		return 0, 0, len(channels), "创建目录失败: " + err.Error()
	}
	relPath := relDir + "/" + fileName + ".xlsx"
	if err := writeXlsx(filepath.Join(".", "public", relPath), header, rows); err != nil {
		return 0, 0, len(channels), "生成报表失败: " + err.Error()
	}

	database.DB().Table("channel_score_report").Create(map[string]interface{}{
		"day": day, "file_name": fileName, "file_url": relPath, "create_time": now.Unix(),
	})
	return len(channels), len(channels), 0, ""
}

// queryChannelScore 按资源方查余额（对齐 PHP settleOrder 各分支）
func queryChannelScore(ctx context.Context, ch scoreChannel) scoreResult {
	res := scoreResult{Score: 0, Dsp: "查询成功"}
	switch ch.SourceType {
	case 1:
		t := time.Now().Unix()
		sign := md5hex(fmt.Sprintf("channel=%st=%d%s", ch.Channel, t, ch.SecretKey))
		body, err := httpx.Default().PostForm("https://zqdql.svenkvint.com/api/queryScore",
			url.Values{"t": {fmt.Sprint(t)}, "channel": {ch.Channel}, "sign": {sign}}, nil)
		m, err2 := decodeJSONMap(body, err)
		if err2 != nil || toInt2(m["code"]) != 0 {
			res.Score = 0
			res.Dsp = "接口报错: " + strVal2(m["msg"])
			return res
		}
		res.Score = toInt64v(m["score"])
	case 2:
		u := fmt.Sprintf("https://api.gaga-sms.com/api/userBalance?userid=%s&token=%s", ch.Channel, ch.SecretKey)
		m, err := decodeJSONMap(httpx.Default().Get(u, nil))
		if err != nil || toInt2(m["code"]) != 1001 {
			res.Dsp = "接口报错: " + strVal2(m["message"])
			return res
		}
		if data, ok := m["data"].(map[string]interface{}); ok {
			res.Score = toInt64v(data["integral"])
		}
	case 4:
		m, err := decodeJSONMap(httpx.Default().PostJSON(
			"https://d2sqozkexwanrq.cloudfront.net/api/balance",
			map[string]interface{}{"appKey": ch.Channel, "secretKey": ch.SecretKey}, nil))
		if err != nil || toInt2(m["status"]) != 0 {
			bs, _ := json.Marshal(m)
			res.Dsp = "接口报错: " + string(bs)
			return res
		}
		res.Score = toInt64v(m["balance"])
	case 3, 5, 6:
		res.Dsp = "暂不支持查询"
	}
	return res
}

// ---------------------------------------------------------------------------
// 极简 xlsx 生成（archive/zip + 内联字符串，无第三方依赖）
// ---------------------------------------------------------------------------

func writeXlsx(path string, header []string, rows [][]string) error {
	f, err := os.Create(path)
	if err != nil {
		return err
	}
	defer f.Close()
	zw := zip.NewWriter(f)
	defer zw.Close()

	add := func(name, content string) {
		w, _ := zw.Create(name)
		w.Write([]byte(content))
	}

	add("[Content_Types].xml", `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>`)
	add("_rels/.rels", `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>`)
	add("xl/workbook.xml", `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>`)
	add("xl/_rels/workbook.xml.rels", `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>`)
	add("xl/worksheets/sheet1.xml", sheetXML(header, rows))
	return nil
}

func sheetXML(header []string, rows [][]string) string {
	var sb strings.Builder
	sb.WriteString(`<?xml version="1.0" encoding="UTF-8" standalone="yes"?>`)
	sb.WriteString(`<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="20" width="25" customWidth="1"/></cols><sheetData>`)
	writeRow := func(r int, cells []string) {
		sb.WriteString(fmt.Sprintf(`<row r="%d">`, r))
		for i, v := range cells {
			sb.WriteString(fmt.Sprintf(`<c r="%s%d" t="inlineStr"><is><t>%s</t></is></c>`, colName(i), r, xmlEsc(v)))
		}
		sb.WriteString(`</row>`)
	}
	writeRow(1, header)
	for i, row := range rows {
		writeRow(i+2, row)
	}
	sb.WriteString(`</sheetData></worksheet>`)
	return sb.String()
}

func colName(i int) string {
	s := ""
	for i >= 0 {
		s = string(rune('A'+i%26)) + s
		i = i/26 - 1
	}
	return s
}

func xmlEsc(s string) string {
	s = strings.ReplaceAll(s, "&", "&amp;")
	s = strings.ReplaceAll(s, "<", "&lt;")
	s = strings.ReplaceAll(s, ">", "&gt;")
	return s
}

// 小工具（避免与 handler 包循环引用）
func md5hex(s string) string {
	sum := md5.Sum([]byte(s))
	return fmt.Sprintf("%x", sum)
}

func decodeJSONMap(body []byte, err error) (map[string]interface{}, error) {
	if err != nil {
		return nil, err
	}
	m := map[string]interface{}{}
	if json.Unmarshal(body, &m) != nil {
		return m, fmt.Errorf("invalid json")
	}
	return m, nil
}

func toInt2(v interface{}) int {
	switch t := v.(type) {
	case float64:
		return int(t)
	case int:
		return t
	case string:
		var i int
		fmt.Sscanf(t, "%d", &i)
		return i
	}
	return 0
}

func toInt64v(v interface{}) int64 {
	switch t := v.(type) {
	case float64:
		return int64(t)
	case string:
		var i int64
		fmt.Sscanf(t, "%d", &i)
		return i
	}
	return 0
}

func strVal2(v interface{}) string {
	switch t := v.(type) {
	case string:
		return t
	case float64:
		return fmt.Sprintf("%v", t)
	case nil:
		return ""
	}
	return fmt.Sprint(v)
}

var _ = model.Order{}
