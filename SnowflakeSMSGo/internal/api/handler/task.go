package handler

import (
	"strings"
	"time"

	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/service/poller"
)

// ---------------------------------------------------------------------------
// 轮询任务管理（Go 版轮询引擎配套接口，无 PHP 对应）
// ---------------------------------------------------------------------------

// TaskList 任务列表（支持 status/task_type 过滤 + 分页）
// task_config 任务量小（默认 8 条），先全量取出再过滤分页
func TaskList(c *gin.Context) {
	page, size := pageParams(c)
	status := postInt(c, "status", 0)
	taskType := strings.TrimSpace(postOrQuery(c, "task_type"))
	name := strings.TrimSpace(postOrQuery(c, "name"))

	tasks, _, err := poller.QueryTasks(0, 0)
	if err != nil {
		core.Logf("task", "任务列表查询失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}

	filtered := make([]poller.TaskConfig, 0, len(tasks))
	for _, t := range tasks {
		if status > 0 && t.Status != status {
			continue
		}
		if taskType != "" && t.TaskType != taskType {
			continue
		}
		if name != "" && !strings.Contains(t.Name, name) {
			continue
		}
		filtered = append(filtered, t)
	}

	total := int64(len(filtered))
	start := (page - 1) * size
	if start > len(filtered) {
		start = len(filtered)
	}
	end := start + size
	if end > len(filtered) {
		end = len(filtered)
	}
	data := filtered[start:end]
	if data == nil {
		data = []poller.TaskConfig{}
	}
	core.ReturnPage(c, 0, "success", data, total)
}

// TaskUpdate 更新任务配置（name/interval_sec/period_valid/concurrency/status/source_types）
// 修改 interval_sec 时 next_run_at 重置为当前时间，立即生效
func TaskUpdate(c *gin.Context) {
	id := postInt64(c, "id", 0)
	if id <= 0 {
		core.ReturnJson(c, -1, "参数错误", nil)
		return
	}

	fields := make(map[string]interface{})
	if name := strings.TrimSpace(postOrQuery(c, "name")); name != "" {
		fields["name"] = name
	}
	if postOrQuery(c, "interval_sec") != "" {
		fields["interval_sec"] = postInt(c, "interval_sec", 0)
		// 改间隔后立即生效
		fields["next_run_at"] = time.Now().Unix()
	}
	if postOrQuery(c, "period_valid") != "" {
		fields["period_valid"] = postInt(c, "period_valid", 0)
	}
	if postOrQuery(c, "concurrency") != "" {
		fields["concurrency"] = postInt(c, "concurrency", 0)
	}
	if postOrQuery(c, "status") != "" {
		status := postInt(c, "status", 0)
		if status != 1 && status != 2 {
			core.ReturnJson(c, -1, "status 参数错误，1启用 2停用", nil)
			return
		}
		fields["status"] = status
	}
	if postOrQuery(c, "is_empty_log") != "" {
		v := postInt(c, "is_empty_log", 0)
		if v != 1 && v != 2 {
			core.ReturnJson(c, -1, "is_empty_log 参数错误，1无订单也写日志 2不写", nil)
			return
		}
		fields["is_empty_log"] = v
	}
	if sourceTypes := strings.TrimSpace(postOrQuery(c, "source_types")); sourceTypes != "" {
		fields["source_types"] = sourceTypes
	}

	if len(fields) == 0 {
		core.ReturnJson(c, -1, "没有需要更新的字段", nil)
		return
	}

	if err := poller.UpdateTask(id, fields); err != nil {
		core.Logf("task", "任务更新失败, id=%d: %v", id, err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	core.ReturnJson(c, 0, "success", nil)
}

// TaskTrigger 手动触发任务执行
func TaskTrigger(c *gin.Context) {
	taskID := postInt64(c, "task_id", 0)
	if taskID <= 0 {
		core.ReturnJson(c, -1, "参数错误", nil)
		return
	}

	if err := poller.E().ManualRun(taskID); err != nil {
		core.Logf("task", "任务手动触发失败, task_id=%d: %v", taskID, err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	core.ReturnJson(c, 0, "已触发", nil)
}

// TaskLogs 任务运行记录（task_id 可空，空查全部）
func TaskLogs(c *gin.Context) {
	page, size := pageParams(c)
	taskID := postInt64(c, "task_id", 0)

	logs, total, err := poller.QueryRunLogs(taskID, page, size)
	if err != nil {
		core.Logf("task", "任务运行记录查询失败: %v", err)
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	if logs == nil {
		logs = []poller.RunRecord{}
	}
	core.ReturnPage(c, 0, "success", logs, total)
}
