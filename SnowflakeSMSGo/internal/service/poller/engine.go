// Package poller 验证码轮询引擎 + 任务调度管理器。
//
// 替代原 PHP “每个资源方一条 10 秒定时任务”的方案：
// 任务统一存储在 task_config 表，调度器按各任务自身间隔触发，
// 通过 HTTP API 即可启停任务、修改间隔/并发，无需改 crontab。
// 每个轮询周期内分两段流水线：
//  1. 生产者：订单以协程并发请求资源方接口（信号量限流），只做 HTTP 不碰数据库；
//  2. 消费者：取到验证码的订单进入管道，由固定数量的 worker 消费执行
//     ordersvc.HandleOrder（事务 + 行锁），对齐原 PHP Coroutine\Channel
//     “协程外串行处理”的模型，防止并发事务过多压垮数据库。
package poller

import (
	"context"
	"fmt"
	"strconv"
	"strings"
	"sync"
	"time"

	"gorm.io/gorm"

	"snowflake-sms/internal/config"
	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	"snowflake-sms/internal/model"
	"snowflake-sms/internal/service/ordersvc"
)

// TaskConfig 任务配置表 task_config（首次启动自动建表）
type TaskConfig struct {
	ID          int64  `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	Name        string `gorm:"column:name" json:"name"`                 // 任务名称
	TaskType    string `gorm:"column:task_type" json:"task_type"`       // poll=轮询取码 expire=过期处理 cron=定时脚本
	TaskKey     string `gorm:"column:task_key" json:"task_key"`         // cron 类型对应的处理器标识（cronjob 注册表）
	SourceTypes string `gorm:"column:source_types" json:"source_types"` // 资源方ID，逗号分隔
	IntervalSec int    `gorm:"column:interval_sec" json:"interval_sec"` // 执行间隔（秒）
	PeriodValid int    `gorm:"column:period_valid" json:"period_valid"` // 订单时间窗口（秒），poll 用
	Concurrency int    `gorm:"column:concurrency" json:"concurrency"`   // 单任务并发上限，0=默认
	Status      int    `gorm:"column:status" json:"status"`             // 1启用 2停用
	IsEmptyLog  int    `gorm:"column:is_empty_log" json:"is_empty_log"` // 无订单时是否写运行日志：1写 2/0不写
	Remark      string `gorm:"column:remark" json:"remark"`
	LastRunAt   int64  `gorm:"column:last_run_at" json:"last_run_at"`
	NextRunAt   int64  `gorm:"column:next_run_at" json:"next_run_at"`
	CreateTime  int64  `gorm:"column:create_time" json:"create_time"`
	UpdateTime  int64  `gorm:"column:update_time" json:"update_time"`
}

func (TaskConfig) TableName() string { return "task_config" }

// RunRecord 任务运行记录 task_run_log
type RunRecord struct {
	ID          int64  `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	TaskID      int64  `gorm:"column:task_id" json:"task_id"`
	TaskName    string `gorm:"column:task_name" json:"task_name"`
	SourceTypes string `gorm:"column:source_types" json:"source_types"`
	FoundNum    int    `gorm:"column:found_num" json:"found_num"`
	SuccessNum  int    `gorm:"column:success_num" json:"success_num"`
	FailNum     int    `gorm:"column:fail_num" json:"fail_num"`
	CostMillis  int64  `gorm:"column:cost_millis" json:"cost_millis"`
	Error       string `gorm:"column:error" json:"error"`
	TriggerType int    `gorm:"column:trigger_type" json:"trigger_type"` // 1自动 2手动
	CreateTime  int64  `gorm:"column:create_time" json:"create_time"`
}

func (RunRecord) TableName() string { return "task_run_log" }

// Engine 轮询引擎
type Engine struct {
	globalSem chan struct{}         // 全局并发信号量
	srcSemMu  sync.Mutex            // 保护 srcSems
	srcSems   map[int]chan struct{} // 每个资源方的并发信号量
	running   sync.Map              // taskID -> bool，防止任务重入
	cfg       *config.PollerConfig
}

var engine *Engine
var engineOnce sync.Once

// E 获取全局引擎
func E() *Engine {
	engineOnce.Do(func() {
		c := config.C().Poller
		engine = &Engine{
			globalSem: make(chan struct{}, c.GlobalConcurrency),
			srcSems:   make(map[int]chan struct{}),
			cfg:       &c,
		}
	})
	return engine
}

// CronFunc 定时脚本处理器：返回本次处理数量（供运行日志统计）与错误信息
type CronFunc func(ctx context.Context) (foundNum, successNum, failNum int, errMsg string)

// cronRegistry cron 任务处理器注册表（key = task_config.task_key）
var cronRegistry = map[string]CronFunc{}

// RegisterCron 注册定时脚本处理器（服务启动时由 cronjob 包调用）
func RegisterCron(key string, fn CronFunc) {
	if key != "" && fn != nil {
		cronRegistry[key] = fn
	}
}

// InitDB 建表 + 写入默认任务（若表为空）
func (e *Engine) InitDB() {
	db := database.DB()
	if err := db.AutoMigrate(&TaskConfig{}, &RunRecord{}); err != nil {
		core.Logf("poller", "任务表建表失败: %v", err)
		return
	}
	// channel_config 补充取码日志开关字段 is_fetch_log（幂等，已存在则跳过）
	if err := db.AutoMigrate(&model.ChannelConfig{}); err != nil {
		core.Logf("poller", "channel_config 字段迁移失败: %v", err)
	}
	// order_stat_hour 小时统计表（部分环境未建表，幂等创建）
	if err := db.AutoMigrate(&model.OrderStatHour{}); err != nil {
		core.Logf("poller", "order_stat_hour 建表失败: %v", err)
	}
	// code_recover 取码成功留痕表（漏码兜底，幂等创建）
	if err := db.AutoMigrate(&model.CodeRecover{}); err != nil {
		core.Logf("poller", "code_recover 建表失败: %v", err)
	}
	// 字符集兜底：部分环境数据库默认字符集非 utf8mb4（如 latin1/utf8），
	// AutoMigrate 建出的表存中文会报 Error 1366，启动时检查并修正
	for _, table := range []string{"task_config", "task_run_log"} {
		var collation string
		db.Raw("SELECT TABLE_COLLATION FROM information_schema.TABLES "+
			"WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?", table).Scan(&collation)
		if collation != "" && !strings.HasPrefix(strings.ToLower(collation), "utf8mb4") {
			if err := db.Exec(fmt.Sprintf(
				"ALTER TABLE %s CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci", table)).Error; err != nil {
				core.Logf("poller", "表 %s 字符集修正失败: %v", table, err)
			} else {
				core.Logf("poller", "表 %s 字符集已修正为 utf8mb4（原 collation %s）", table, collation)
			}
		}
	}
	// 默认任务：与原来各资源方 10s 轮询 + 过期处理对齐
	type defTask struct {
		name        string
		taskType    string
		sourceTypes string
		interval    int
		periodValid int
	}
	defaults := []defTask{
		{"轮询取码-资源方1/10", "poll", "1,10", 60, config.C().Poller.PeriodValidSourceOne},
		{"轮询取码-资源方2/15", "poll", "2,15", 20, config.C().Poller.PeriodValid},
		{"轮询取码-资源方3/4/11", "poll", "3,4,11", 10, config.C().Poller.PeriodValid},
		{"轮询取码-资源方5/8/14/16", "poll", "5,8,14,16", 10, config.C().Poller.PeriodValid},
		{"轮询取码-资源方6/7", "poll", "6,7", 10, config.C().Poller.PeriodValid},
		{"轮询取码-资源方9", "poll", "9", 10, config.C().Poller.PeriodValid},
		{"轮询取码-资源方12/13/17/18", "poll", "12,13,17,18", 10, config.C().Poller.PeriodValid},
		{"过期订单处理", "expire", "1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18", 60, config.C().Expire.OrderExpireSeconds},
	}
	var count int64
	db.Model(&TaskConfig{}).Count(&count)
	now := time.Now().Unix()
	if count == 0 {
		// 相位错开：相邻任务首次执行时间依次错开 2 秒，避免同刻并发打满数据库/协程
		for i, d := range defaults {
			t := TaskConfig{
				Name:        d.name,
				TaskType:    d.taskType,
				SourceTypes: d.sourceTypes,
				IntervalSec: d.interval,
				PeriodValid: d.periodValid,
				Concurrency: 0,
				Status:      1,
				NextRunAt:   now + int64(i*2),
				CreateTime:  now,
			}
			if err := db.Create(&t).Error; err != nil {
				core.Logf("poller", "默认任务写入失败: %v", err)
			}
		}
		core.Log("task_config 初始化默认轮询任务完成", "poller")
	}

	// 定时脚本任务（对齐原 crontab，按 task_key 幂等补充）
	// dailyAt: 每天首次运行的本地时刻（时:分），用于初始化 next_run_at
	cronSeeds := []struct {
		key        string
		name       string
		interval   int
		dailyAt    string // "HH:MM"，空表示立即首次运行
		isEmptyLog int
	}{
		{"user_consume_stat", "用户消费统计", 86400, "08:30", 1},
		{"order_stat_1", "订单统计-生成订单", 86400, "08:40", 1},
		{"order_stat_2", "订单统计-请求响应", 86400, "08:50", 1},
		{"del_log_file", "清理日志文件", 86400, "00:10", 1},
		{"channel_score_report", "渠道余额月报表", 86400, "16:00", 1},
		{"order_stat_hour", "小时订单统计", 3600, "", 1},
		{"delete_order_before", "清理order_before表", 3600, "", 1},
		{"expire_order_repair", "过期订单修复", 1200, "", 2},
		{"update_product_limit", "用户项目次数补充", 60, "", 2},
		{"check_channel_limit", "渠道项目限制检查", 60, "", 2},
	}
	immediateIdx := 0
	for _, cs := range cronSeeds {
		var cnt int64
		db.Model(&TaskConfig{}).Where("task_key = ?", cs.key).Count(&cnt)
		if cnt > 0 {
			continue
		}
		nextRun := now
		if cs.dailyAt != "" {
			nowT := time.Now()
			hhmm := strings.Split(cs.dailyAt, ":")
			h, _ := strconv.Atoi(hhmm[0])
			m, _ := strconv.Atoi(hhmm[1])
			today := time.Date(nowT.Year(), nowT.Month(), nowT.Day(), h, m, 0, 0, nowT.Location())
			if !today.After(nowT) {
				today = today.Add(24 * time.Hour)
			}
			nextRun = today.Unix()
		} else {
			// 立即首跑的任务按加入顺序每次错开 30 秒，避免同刻触发
			nextRun = now + int64(immediateIdx*30)
			immediateIdx++
		}
		t := TaskConfig{
			Name:        cs.name,
			TaskType:    "cron",
			TaskKey:     cs.key,
			IntervalSec: cs.interval,
			Status:      1,
			IsEmptyLog:  cs.isEmptyLog,
			NextRunAt:   nextRun,
			CreateTime:  now,
		}
		if err := db.Create(&t).Error; err != nil {
			core.Logf("poller", "定时脚本任务[%s]写入失败: %v", cs.key, err)
		} else {
			core.Logf("poller", "定时脚本任务[%s]已加入调度", cs.name)
		}
	}

	// 相位修复（幂等）：旧版写入的 poll/expire 任务可能全部同相（next_run_at 相同），
	// 会在同一扫描周期同时触发、并发打满数据库/协程。统一重排到「间隔网格 + 任务ID偏移」
	// 的错开时刻；已错开的任务计算结果与现值一致，不会重复更新。cron 任务保持原时刻不动。
	nowFix := time.Now().Unix()
	var fixTasks []TaskConfig
	db.Where("task_type IN ?", []string{"poll", "expire"}).Find(&fixTasks)
	for _, ft := range fixTasks {
		iv := int64(ft.IntervalSec)
		if iv <= 0 {
			continue
		}
		desired := nowFix - (nowFix % iv) + (ft.ID % iv)
		for desired <= nowFix {
			desired += iv
		}
		if ft.NextRunAt != desired {
			db.Model(&TaskConfig{}).Where("id = ?", ft.ID).Update("next_run_at", desired)
			core.Logf("poller", "任务[%s]执行时刻已错开: next_run_at %d -> %d", ft.Name, ft.NextRunAt, desired)
		}
	}
}

// srcSem 取资源方信号量
func (e *Engine) srcSem(sourceType int) chan struct{} {
	e.srcSemMu.Lock()
	defer e.srcSemMu.Unlock()
	sem, ok := e.srcSems[sourceType]
	if !ok {
		sem = make(chan struct{}, e.cfg.PerSourceConcurrency)
		e.srcSems[sourceType] = sem
	}
	return sem
}

// Start 启动调度器（阻塞调用，放在 goroutine 中）
func (e *Engine) Start(ctx context.Context) {
	e.InitDB()
	refresh := time.Duration(e.cfg.SchedulerRefresh) * time.Second
	if refresh <= 0 {
		// 扫描精度必须小于任务错开粒度（取码任务按 id 错开 1 秒以上），
		// 否则错开的任务会被合并到同一扫描 tick 同时触发
		refresh = time.Second
	}
	ticker := time.NewTicker(refresh)
	defer ticker.Stop()
	core.Logf("poller", "轮询引擎启动，刷新间隔 %v", refresh)
	e.schedule(ctx) // 立即跑一轮
	for {
		select {
		case <-ctx.Done():
			core.Log("轮询引擎退出", "poller")
			return
		case <-ticker.C:
			e.schedule(ctx)
		}
	}
}

// schedule 扫描到期的任务并触发
func (e *Engine) schedule(ctx context.Context) {
	var tasks []TaskConfig
	if err := database.DB().Where("status = 1").Find(&tasks).Error; err != nil {
		core.Logf("poller", "读取任务配置失败: %v", err)
		return
	}
	now := time.Now().Unix()
	for _, t := range tasks {
		if t.NextRunAt > now {
			continue
		}
		// 下次执行时间：
		// - poll/expire：锚定在「间隔网格 + 任务ID偏移」（offset = id % interval），
		//   同间隔的任务执行时刻天然错开，避免同刻触发并发打满数据库/协程；
		//   跳过错过的周期，避免任务长期停用后一次性爆发补跑
		// - cron：锚定任务自身的计划时刻，保持每日固定时刻/原相位不变
		interval := int64(t.IntervalSec)
		var nextRun int64
		switch {
		case interval <= 0:
			nextRun = now + 60
		case t.TaskType == "poll" || t.TaskType == "expire":
			nextRun = now - (now % interval) + (t.ID % interval)
			for nextRun <= now {
				nextRun += interval
			}
		default:
			nextRun = t.NextRunAt + interval
			for nextRun <= now {
				nextRun += interval
			}
		}
		// 抢占：更新 next_run_at，成功才执行（多实例部署下避免重复触发）
		res := database.DB().Model(&TaskConfig{}).
			Where("id = ? AND next_run_at = ?", t.ID, t.NextRunAt).
			Updates(map[string]interface{}{"next_run_at": nextRun})
		if res.Error != nil || res.RowsAffected == 0 {
			continue
		}
		if _, loaded := e.running.LoadOrStore(t.ID, true); loaded {
			core.Logf("poller", "任务[%s]上一轮尚未结束，本轮跳过", t.Name)
			continue
		}
		task := t
		if t.TaskType == "expire" {
			task.TaskType = "expire"
		}
		go func() {
			defer e.running.Delete(task.ID)
			database.DB().Model(&TaskConfig{}).Where("id = ?", task.ID).
				Update("last_run_at", time.Now().Unix())
			e.execTask(ctx, &task, 1)
		}()
	}
}

// execTask 执行一个任务
func (e *Engine) execTask(ctx context.Context, t *TaskConfig, triggerType int) {
	start := time.Now()
	record := RunRecord{
		TaskID:      t.ID,
		TaskName:    t.Name,
		SourceTypes: t.SourceTypes,
		TriggerType: triggerType,
		CreateTime:  start.Unix(),
	}
	defer func() {
		if r := recover(); r != nil {
			record.Error = fmt.Sprintf("panic: %v", r)
			core.Logf("poller", "任务[%s] panic: %v", t.Name, r)
		}
		record.CostMillis = time.Since(start).Milliseconds()
		// 空日志开关：未查到订单且任务未开启"无单记日志"时跳过写入（日志太多难排查）；
		// 执行出错（record.Error 非空）时始终记录
		if record.FoundNum == 0 && record.Error == "" && t.IsEmptyLog != 1 {
			return
		}
		database.DB().Create(&record)
	}()

	sources := parseSources(t.SourceTypes)
	if len(sources) == 0 && t.TaskType != "cron" {
		record.Error = "source_types 为空"
		return
	}

	// 按任务类型分发
	switch t.TaskType {
	case "expire":
		e.execExpireTask(t, sources, &record)
		return
	case "cron":
		fn, ok := cronRegistry[t.TaskKey]
		if !ok {
			record.Error = "未注册的定时脚本: " + t.TaskKey
			return
		}
		found, success, fail, errMsg := fn(ctx)
		record.FoundNum = found
		record.SuccessNum = success
		record.FailNum = fail
		record.Error = errMsg
		return
	}

	period := t.PeriodValid
	if period <= 0 {
		period = e.cfg.PeriodValid
	}
	end := time.Now().Unix()
	// 取码窗口向后延长 fetch_window_extra 秒：订单到达 period_valid 后并不会立刻过期，
	// 还要等过期任务（默认 60s 一轮）真正置过期。原窗口一到 period_valid 就停止取码，
	// "到期~过期任务执行"之间的空窗期（最长约一个过期任务间隔）资源方来码会永远丢失，
	// 表现为"资源方有验证码我们却没获取到"。窗口拉长后这段时间内仍会取码，
	// 已过期（status!=0）的订单由查询条件天然排除，不会重复处理
	begin := end - int64(period) - int64(e.fetchWindowExtra())

	// 查询订单
	orders, err := e.queryOrders(begin, end, sources)
	if err != nil {
		record.Error = err.Error()
		core.Logf("poller", "任务[%s]查询订单失败: %v", t.Name, err)
		return
	}
	record.FoundNum = len(orders)
	if len(orders) == 0 {
		return
	}

	// 渠道配置 + 产品映射
	channelCfg := ordersvc.GetRedisChannelConfig()
	needProduct := false
	for _, s := range sources {
		if s == 3 || s == 14 || s == 16 {
			needProduct = true
		}
	}
	productMap := map[int]model.Product{}
	if needProduct {
		var products []model.Product
		if err := database.DB().Find(&products).Error; err == nil {
			for _, p := range products {
				productMap[p.ProductID] = p
			}
		}
	}

	core.Logf("poller", "任务[%s]开始执行，订单数: %d, 窗口: %d~%d, 资源方: %s", t.Name, len(orders), begin, end, t.SourceTypes)

	// 管道：生产者（取码协程）-> 消费者（固定 worker 执行订单事务）
	itemCh := make(chan fetchedItem, minInt(len(orders), 1000))
	var prodWg sync.WaitGroup
	var okCount, failCount int64
	var cntMu sync.Mutex

	for i := range orders {
		order := orders[i]
		prodWg.Add(1)
		go func() {
			defer prodWg.Done()
			e.globalSem <- struct{}{}
			defer func() { <-e.globalSem }()

			sem := e.srcSem(order.SourceType)
			select {
			case sem <- struct{}{}:
				defer func() { <-sem }()
			case <-time.After(30 * time.Second):
				cntMu.Lock()
				failCount++
				cntMu.Unlock()
				core.Logf("poller", "任务[%s]资源方[%d]并发等待超时，source_task_id: %s, task_id: %s", t.Name, order.SourceType, order.SourceTaskID, order.TaskID)
				return
			}

			if ctx.Err() != nil {
				return
			}

			fr := FetchCode(&order, channelCfg, productMap)
			// 渠道开启取码日志时，把资源方接口原始返回写入 log/fetch/YYYYMMDD/app_api_<资源方>.log
			if chCfg, ok := channelCfg[order.ChannelID]; ok && chCfg.IsFetchLog == 1 {
				core.LogSub("fetch", fmt.Sprintf("api_%d", order.SourceType),
					fmt.Sprintf("source_task_id=%s task_id=%s req=%s resp=%s err=%s",
						order.SourceTaskID, order.TaskID, fr.Req, fr.Raw, fr.Err))
			}
			// 资源方18：订单进入过期前最后一分钟（remain<=60，含过期后等待过期任务执行的空窗期，
			// 此时因窗口延长仍会取到码）时，无条件记录取码原始返回与请求参数，
			// 用于区分"资源方到点未来码"与"来码但更新失败"，并支持 a=1002 参数错误排查
			if order.SourceType == 18 {
				if remain := order.CreateTime + int64(config.C().Expire.OrderExpireSeconds) - time.Now().Unix(); remain <= 60 {
					core.LogSub("fetch", "api_18",
						fmt.Sprintf("expire_last_minute=1 remain=%ds source_task_id=%s task_id=%s req=%s resp=%s err=%s",
							remain, order.SourceTaskID, order.TaskID, fr.Req, fr.Raw, fr.Err))
				}
			}
			if !fr.OK {
				// 只记录"请求不通/响应异常"（网络层失败、非JSON响应）；请求通但暂无验证码是轮询常态，不记错误日志
				if strings.HasPrefix(fr.Err, "请求失败") || strings.HasPrefix(fr.Err, "响应解析失败") {
					core.Logf("poller", "任务[%s]获取验证码失败，source_task_id: %s, task_id: %s, source_type: %d, 原因: %s", t.Name, order.SourceTaskID, order.TaskID, order.SourceType, fr.Err)
				}
				return
			}
			// 取到码先留痕（漏码兜底）：后续订单更新即使失败，过期处理前也能据此补回
			saveRecoveredCode(&order, fr)
			// 只负责进管道，事务交给消费者 worker，避免并发事务压垮数据库
			itemCh <- fetchedItem{order: order, apiParam: ordersvc.ApiParam{
				TaskStatus: 1,
				Vcode:      fr.Vcode,
				Imsi:       fr.Imsi,
			}}
		}()
	}

	// 生产者全部完成后关闭管道
	go func() {
		prodWg.Wait()
		close(itemCh)
	}()

	// 消费者：固定 worker 串行执行订单事务（对齐原 PHP Channel 模型）
	var consWg sync.WaitGroup
	for w := 0; w < e.orderWorkers(); w++ {
		consWg.Add(1)
		go func() {
			defer consWg.Done()
			for item := range itemCh {
				ok, errMsg := ordersvc.HandleOrder(&item.order, item.apiParam, true)
				cntMu.Lock()
				if ok {
					okCount++
				} else {
					failCount++
					// 资源方18：已取到验证码但订单更新失败时，把验证码一并记入取码日志，
					// 与 expire_last_minute 日志配合可定位"来码但更新失败"的订单
					if item.order.SourceType == 18 && item.apiParam.Vcode != "" {
						core.LogSub("fetch", "api_18",
							fmt.Sprintf("fetch_ok_update_fail source_task_id=%s task_id=%s vcode=%s err=%s",
								item.order.SourceTaskID, item.order.TaskID, item.apiParam.Vcode, errMsg))
					}
					core.Logf("poller", "任务[%s]订单处理失败，source_task_id: %s, task_id: %s, err: %s", t.Name, item.order.SourceTaskID, item.order.TaskID, errMsg)
				}
				cntMu.Unlock()
			}
		}()
	}
	consWg.Wait()

	record.SuccessNum = int(okCount)
	record.FailNum = int(failCount)
	core.Logf("poller", "任务[%s]执行完成，订单数: %d, 成功: %d, 失败: %d, 耗时: %v",
		t.Name, len(orders), okCount, failCount, time.Since(start))
}

// fetchedItem 管道元素：取到验证码待落库的订单
type fetchedItem struct {
	order    model.Order
	apiParam ordersvc.ApiParam
}

// orderWorkers 订单处理 worker 数（消费端并发 = 数据库并发事务上限）
func (e *Engine) orderWorkers() int {
	if e.cfg.OrderWorkers > 0 {
		return e.cfg.OrderWorkers
	}
	return 10
}

// fetchWindowExtra 取码窗口在 period_valid 基础上向后延长的秒数。
// 需覆盖"订单到期 ~ 过期任务真正执行"的空窗期（默认过期任务 60s 一轮），
// 配置缺失/非正数时用默认值 90
func (e *Engine) fetchWindowExtra() int {
	if e.cfg.FetchWindowExtra > 0 {
		return e.cfg.FetchWindowExtra
	}
	return 90
}

func minInt(a, b int) int {
	if a < b {
		return a
	}
	return b
}

// execExpireTask 过期订单处理：超过有效期仍获取中的订单置为已过期并返还积分
// 对齐原 SwooleExpireOrderSourceThree：窗口 [now-period-180, now-period]
func (e *Engine) execExpireTask(t *TaskConfig, sources []int, record *RunRecord) {
	period := t.PeriodValid
	if period <= 0 {
		period = config.C().Expire.OrderExpireSeconds
	}
	now := time.Now().Unix()
	end := now - int64(period)
	begin := end - 180

	orders, err := e.queryOrders(begin, end, sources)
	if err != nil {
		record.Error = err.Error()
		core.Logf("expire", "任务[%s]查询订单失败: %v", t.Name, err)
		return
	}
	// 只处理确实已过失效期的订单
	var expired []model.Order
	for i := range orders {
		if orders[i].CreateTime+int64(period) <= now {
			expired = append(expired, orders[i])
		}
	}
	record.FoundNum = len(expired)
	if len(expired) == 0 {
		return
	}

	core.Logf("expire", "任务[%s]开始执行，过期订单数: %d", t.Name, len(expired))

	// 漏码兜底：过期前先查取码留痕，已取到码的订单改为按完成补结算（is_expired=1），
	// 只真正过期没有码的订单；顺手清理超期留痕
	cleanupRecoveredCodes()
	taskIDs := make([]string, 0, len(expired))
	for i := range expired {
		taskIDs = append(taskIDs, expired[i].TaskID)
	}
	recovered := RecoveredCodes(taskIDs)
	if len(recovered) > 0 {
		core.Logf("expire", "任务[%s]留痕命中 %d 单，过期前补回验证码", t.Name, len(recovered))
	}

	// 与取码任务同一模型：订单进管道，固定 worker 消费执行事务
	itemCh := make(chan fetchedItem, minInt(len(expired), 1000))
	for i := range expired {
		order := expired[i]
		apiParam := ordersvc.ApiParam{
			TaskStatus: 2,
			Vcode:      "",
			IsExpired:  0,
		}
		if rec, ok := recovered[order.TaskID]; ok {
			apiParam = ordersvc.ApiParam{
				TaskStatus: 1,
				Vcode:      rec.Vcode,
				Imsi:       rec.Imsi,
				IsExpired:  1, // 过期后拿到验证码
			}
		}
		itemCh <- fetchedItem{order: order, apiParam: apiParam}
	}
	close(itemCh)

	var okCount, failCount int64
	var cntMu sync.Mutex
	var consWg sync.WaitGroup
	for w := 0; w < e.orderWorkers(); w++ {
		consWg.Add(1)
		go func() {
			defer consWg.Done()
			for item := range itemCh {
				ok, errMsg := ordersvc.HandleOrder(&item.order, item.apiParam, true)
				cntMu.Lock()
				if ok {
					okCount++
					if item.apiParam.TaskStatus == 1 {
						core.Logf("expire", "任务[%s]过期前补回验证码成功，source_task_id: %s, task_id: %s, vcode: %s", t.Name, item.order.SourceTaskID, item.order.TaskID, item.apiParam.Vcode)
					}
				} else {
					failCount++
					core.Logf("expire", "任务[%s]订单过期处理失败，source_task_id: %s, task_id: %s, err: %s", t.Name, item.order.SourceTaskID, item.order.TaskID, errMsg)
				}
				cntMu.Unlock()
			}
		}()
	}
	consWg.Wait()

	record.SuccessNum = int(okCount)
	record.FailNum = int(failCount)
	core.Logf("expire", "任务[%s]执行完成，过期订单数: %d, 成功: %d, 失败: %d", t.Name, len(expired), okCount, failCount)
}

// concurrencyOf 任务并发上限
func (e *Engine) concurrencyOf(t *TaskConfig) int {
	if t.Concurrency > 0 && t.Concurrency < e.cfg.PerSourceConcurrency {
		return t.Concurrency
	}
	return e.cfg.PerSourceConcurrency
}

// queryOrders 按时间窗口+资源方查询未完成订单（跨月分表）
func (e *Engine) queryOrders(begin, end int64, sources []int) ([]model.Order, error) {
	marks := monthMarks(begin, end)
	if len(marks) == 0 {
		marks = []string{time.Now().Format("200601")}
	}
	var orders []model.Order
	for _, mark := range marks {
		table := "order_" + mark
		var batch []model.Order
		err := database.DB().Table(table).
			Select("id", "task_id", "source_task_id", "user_id", "product_id", "channel_id",
				"country_code", "real_country_code", "phone", "phone_code", "callback", "integral",
				"return_integral", "before_integral", "after_integral", "source_type", "status",
				"create_time", "update_time", "table_name", "is_expired").
			Where("status = 0").
			Where("create_time >= ? AND create_time <= ?", begin, end).
			Where("source_type IN ?", sources).
			Limit(5000).
			Find(&batch).Error
		if err != nil {
			// 分表不存在则跳过
			if isTableNotExist(err) {
				continue
			}
			return nil, err
		}
		orders = append(orders, batch...)
	}
	// 补充分表名（查询出的 table_name 可能为空时兜底）
	for i := range orders {
		if orders[i].TableName == "" {
			orders[i].TableName = "order_" + time.Unix(orders[i].CreateTime, 0).Format("200601")
		}
	}
	return orders, nil
}

// monthMarks 时间范围内涉及的月份后缀 YYYYMM（对齐 getMonthByInterval）
func monthMarks(begin, end int64) []string {
	now := time.Now().Unix()
	if end > now {
		end = now
	}
	if begin >= end {
		return []string{time.Unix(begin, 0).Format("200601")}
	}
	var marks []string
	cur := time.Unix(begin, 0)
	endT := time.Unix(end, 0)
	for !cur.After(endT) {
		marks = append(marks, cur.Format("200601"))
		cur = time.Date(cur.Year(), cur.Month()+1, 1, 0, 0, 0, 0, cur.Location())
	}
	// 倒序
	for i, j := 0, len(marks)-1; i < j; i, j = i+1, j-1 {
		marks[i], marks[j] = marks[j], marks[i]
	}
	return marks
}

// MonthMarks 导出给 cronjob：时间范围内涉及的月份后缀 YYYYMM
func MonthMarks(begin, end int64) []string { return monthMarks(begin, end) }

// QueryCronOrders 导出给 cronjob：按时间窗口+资源方查询未完成订单（跨月分表）
func QueryCronOrders(begin, end int64, sources []int) ([]model.Order, error) {
	return E().queryOrders(begin, end, sources)
}

func isTableNotExist(err error) bool {
	if err == nil {
		return false
	}
	return strings.Contains(err.Error(), "doesn't exist") || strings.Contains(err.Error(), "1146")
}

// parseSources "1,2,10" -> []int
func parseSources(s string) []int {
	var out []int
	for _, p := range strings.Split(s, ",") {
		p = strings.TrimSpace(p)
		if p == "" {
			continue
		}
		if n, err := strconv.Atoi(p); err == nil && n > 0 {
			out = append(out, n)
		}
	}
	return out
}

// ManualRun 手动触发任务（管理 API 用），返回运行记录ID
func (e *Engine) ManualRun(taskID int64) error {
	var t TaskConfig
	if err := database.DB().First(&t, taskID).Error; err != nil {
		return err
	}
	if _, loaded := e.running.LoadOrStore(t.ID, true); loaded {
		return fmt.Errorf("任务正在执行中")
	}
	go func() {
		defer e.running.Delete(t.ID)
		e.execTask(context.Background(), &t, 2)
	}()
	return nil
}

// QueryTasks 分页查询任务
func QueryTasks(page, size int) ([]TaskConfig, int64, error) {
	var total int64
	var tasks []TaskConfig
	db := database.DB().Model(&TaskConfig{})
	if err := db.Count(&total).Error; err != nil {
		return nil, 0, err
	}
	if page > 0 && size > 0 {
		db = db.Offset((page - 1) * size).Limit(size)
	}
	err := db.Order("id ASC").Find(&tasks).Error
	return tasks, total, err
}

// QueryRunLogs 任务运行记录
func QueryRunLogs(taskID int64, page, size int) ([]RunRecord, int64, error) {
	var total int64
	var logs []RunRecord
	db := database.DB().Model(&RunRecord{})
	if taskID > 0 {
		db = db.Where("task_id = ?", taskID)
	}
	if err := db.Count(&total).Error; err != nil {
		return nil, 0, err
	}
	if page > 0 && size > 0 {
		db = db.Offset((page - 1) * size).Limit(size)
	}
	err := db.Order("id DESC").Find(&logs).Error
	return logs, total, err
}

// UpdateTask 更新任务配置
func UpdateTask(id int64, fields map[string]interface{}) error {
	fields["update_time"] = time.Now().Unix()
	return database.DB().Model(&TaskConfig{}).Where("id = ?", id).Updates(fields).Error
}

// gorm DB 引用（防止未使用告警）
var _ = gorm.ErrRecordNotFound
