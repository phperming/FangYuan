package poller

import (
	"bufio"
	"encoding/json"
	"os"
	"path/filepath"
	"strings"
	"time"

	"gorm.io/gorm/clause"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	"snowflake-sms/internal/model"
)

// 漏码兜底：取到验证码的瞬间双路留痕（DB code_recover 表 + 本地文件），
// 订单进入过期处理前先查留痕，已取到码的订单按完成补结算（is_expired=1），
// 覆盖两类历史漏码："取到码但订单更新失败"和"取到码但被判定逻辑丢弃前已留痕"。
// 文件兜底覆盖 DB 故障窗口（留痕时 DB 挂了写表失败、之后过期任务恢复执行仍能补回）。

const recoverRetainSeconds = 7 * 86400 // 留痕保留时长，与清理周期对齐

// recoverLogSub / recoverLogFile 留痕文件：log/recover/YYYYMMDD/app_recovered.log
const recoverLogSub = "recover"

// saveRecoveredCode 取到验证码立即留痕（DB 优先，文件必写），任何失败不影响取码主流程
func saveRecoveredCode(order *model.Order, fr FetchResult) {
	now := time.Now().Unix()
	rec := model.CodeRecover{
		TaskID:       order.TaskID,
		SourceTaskID: order.SourceTaskID,
		SourceType:   order.SourceType,
		Vcode:        fr.Vcode,
		Imsi:         fr.Imsi,
		FetchTime:    now,
	}
	if err := database.DB().Clauses(clause.OnConflict{
		Columns: []clause.Column{{Name: "task_id"}},
		DoUpdates: clause.AssignmentColumns(
			[]string{"source_task_id", "source_type", "vcode", "imsi", "fetch_time"}),
	}).Create(&rec).Error; err != nil {
		core.Logf("recover", "留痕写库失败，task_id: %s, vcode: %s, err: %v", order.TaskID, fr.Vcode, err)
	}
	// 文件必写：DB 故障时这是过期补回的最后依据
	line, err := json.Marshal(map[string]interface{}{
		"task_id":        order.TaskID,
		"source_task_id": order.SourceTaskID,
		"source_type":    order.SourceType,
		"vcode":          fr.Vcode,
		"imsi":           fr.Imsi,
		"fetch_time":     now,
	})
	if err == nil {
		core.LogSub(recoverLogSub, "recovered", string(line))
	}
}

// RecoveredCodes 查询一批订单是否已取到验证码：先查 DB 留痕表，未命中再扫本地兜底文件
// （覆盖留痕时 DB 故障、只写入文件的场景）。返回 task_id -> 留痕记录
func RecoveredCodes(taskIDs []string) map[string]model.CodeRecover {
	out := map[string]model.CodeRecover{}
	if len(taskIDs) == 0 {
		return out
	}
	var rows []model.CodeRecover
	if err := database.DB().Where("task_id IN ? AND vcode <> ''", taskIDs).Find(&rows).Error; err != nil {
		core.Logf("recover", "留痕查询失败，按无留痕处理: %v", err)
	} else {
		for _, r := range rows {
			out[r.TaskID] = r
		}
	}
	// 文件兜底：只补 DB 未命中的 task_id
	missing := make([]string, 0, len(taskIDs))
	for _, id := range taskIDs {
		if _, ok := out[id]; !ok {
			missing = append(missing, id)
		}
	}
	if len(missing) == 0 {
		return out
	}
	want := make(map[string]bool, len(missing))
	for _, id := range missing {
		want[id] = true
	}
	for _, f := range recentRecoverFiles(2) {
		for _, rec := range scanRecoverFile(f, want) {
			// 同一订单可能多次取到码，文件按时间追加，后者覆盖前者
			if old, ok := out[rec.TaskID]; ok && old.FetchTime > rec.FetchTime {
				continue
			}
			out[rec.TaskID] = rec
		}
	}
	return out
}

// recentRecoverFiles 最近 n 天的留痕文件路径（不存在自动跳过）
func recentRecoverFiles(days int) []string {
	base := filepath.Join(core.LogDir(), recoverLogSub)
	files := make([]string, 0, days)
	for i := 0; i < days; i++ {
		day := time.Now().AddDate(0, 0, -i).Format("20060102")
		files = append(files, filepath.Join(base, day, "app_recovered.log"))
	}
	return files
}

// scanRecoverFile 扫描单个留痕文件，返回命中 want 的留痕（task_id -> 记录）
func scanRecoverFile(path string, want map[string]bool) map[string]model.CodeRecover {
	out := map[string]model.CodeRecover{}
	f, err := os.Open(path)
	if err != nil {
		return out
	}
	defer f.Close()
	sc := bufio.NewScanner(f)
	sc.Buffer(make([]byte, 0, 64*1024), 1024*1024)
	for sc.Scan() {
		line := sc.Text()
		idx := strings.Index(line, "{")
		if idx < 0 {
			continue
		}
		var rec model.CodeRecover
		if err := json.Unmarshal([]byte(line[idx:]), &rec); err != nil || rec.TaskID == "" || rec.Vcode == "" {
			continue
		}
		if want[rec.TaskID] {
			out[rec.TaskID] = rec
		}
	}
	return out
}

// cleanupRecoveredCodes 清理过期留痕：DB 表按 fetch_time 删，文件按目录日期删
func cleanupRecoveredCodes() {
	deadline := time.Now().Unix() - recoverRetainSeconds
	if err := database.DB().Where("fetch_time < ?", deadline).Delete(&model.CodeRecover{}).Error; err != nil {
		core.Logf("recover", "留痕清理失败: %v", err)
	}
	base := filepath.Join(core.LogDir(), recoverLogSub)
	cutDay := time.Now().AddDate(0, 0, -7).Format("20060102")
	entries, err := os.ReadDir(base)
	if err != nil {
		return
	}
	for _, e := range entries {
		if e.IsDir() && e.Name() < cutDay {
			_ = os.RemoveAll(filepath.Join(base, e.Name()))
		}
	}
}
