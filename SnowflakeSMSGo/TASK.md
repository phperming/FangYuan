# 任务管理及运行逻辑说明

> 适用版本：SnowflakeSMSGo（Gin + Go 协程重构版）
> 相关代码：`internal/service/poller/engine.go`、`internal/api/handler/task.go`、`cmd/server/main.go`

## 1. 任务是自动运行的吗？

**是，完全自动，无需任何手动启动或 crontab 配置。**

服务进程启动时（`cmd/server/main.go:38`）会同时拉起一个调度器协程：

```
go poller.E().Start(ctx)
```

调度器行为：

1. 首次启动自动建表 `task_config` / `task_run_log`（表为空时写入默认任务）；
2. 每 `scheduler_refresh_interval` 秒（默认 1 秒）扫描一次 `task_config` 表；
3. 所有 `status = 1`（启用）且 `next_run_at <= 现在` 的任务被自动触发执行；
4. 执行前先把 `next_run_at` 更新为 `now + interval_sec`（数据库原子抢占），然后异步执行；
5. 上一轮没执行完的任务本轮自动跳过（防重入），不会叠加。

后台「配置管理 → 任务管理」页面只是**管理任务配置**（改间隔、启停、手动触发、看记录），任务本身始终由服务自动调度。

### 1.1 定时脚本任务（替代原 crontab）

原 PHP 版靠系统 crontab 定时 curl 一批脚本接口（订单统计、消费统计、限额补充、日志清理等）。Go 版把这些脚本全部移植为 **cron 类型任务**，统一由上面的调度器管理（`internal/service/cronjob/`），原 crontab 条目可以全部删除：

| task_key | 任务名 | 默认间隔 | 说明（对齐原 crontab） |
|---|---|---|---|
| order_stat_1 | 订单统计-生成订单 | 每天 08:40 | 按 country_code 聚合昨日订单写 order_stat |
| order_stat_2 | 订单统计-请求响应 | 每天 08:50 | 按 real_country_code 聚合写 order_aa_stat，并清理 3 天前 redis 计数 |
| user_consume_stat | 用户消费统计 | 每天 08:30 | 逐用户统计昨日消费/期初期末积分写 user_consume_stat |
| order_stat_hour | 小时订单统计 | 每小时 | 汇总上一小时 redis 请求数 + 订单数写 order_stat_hour |
| delete_order_before | 清理order_before表 | 每小时 | 删除 15 天前且已完结的预扣款记录 |
| expire_order_repair | 过期订单修复 | 每 20 分钟 | 补漏处理 [now-24h, now-10min] 窗口内漏掉的过期单 |
| update_product_limit | 用户项目次数补充 | 每分钟 | 按 max_limit/1440 累加当日可用次数（redis） |
| check_channel_limit | 渠道项目限制检查 | 每分钟 | 检查渠道产品当日计数，超限更新 limit_pids |
| del_log_file | 清理日志文件 | 每天 00:10 | 删除 30 天前的按日/按月日志目录 |
| channel_score_report | 渠道余额月报表 | 每天 16:00 | 仅在月末真正执行：查各渠道余额生成 xlsx 写 channel_score_report |

这些任务同样可以在任务管理页改间隔/启停/手动触发/看运行记录；每分钟级任务默认关闭"无单记日志"，避免刷屏。

## 2. 与原 PHP 方案的差异

| 项 | PHP 版 | Go 版 |
|---|---|---|
| 任务形态 | 每个资源方一条 crontab，每 10 秒执行一次 | `task_config` 表驱动，每条任务自带间隔，调度器统一扫描 |
| 取码并发 | Swoole 协程 | 原生 Go 协程 + 信号量限流 |
| 订单处理 | 协程取码写 Channel，协程外串行消费 | 相同模型：取码协程 → 管道 → 固定 worker 池消费 |
| 高并发 HTTP | 直接请求（高并发下 DNS 解析超时、请求发不出去） | 连接池 + DNS 缓存（`internal/service/poller/fetch.go` + `internal/config` http 段） |
| 管理方式 | 改 crontab / 改代码 | 后台页面或 API 即时调整，无需重启 |

默认任务与原来 crontab 的对照（首次启动自动写入）：

| 默认任务 | 类型 | 资源方 | 间隔 |
|---|---|---|---|
| 轮询取码-资源方1/10 | poll | 1,10 | 60s |
| 轮询取码-资源方2/15 | poll | 2,15 | 20s |
| 轮询取码-资源方3/4/11 | poll | 3,4,11 | 10s |
| 轮询取码-资源方5/8/14/16 | poll | 5,8,14,16 | 10s |
| 轮询取码-资源方6/7 | poll | 6,7 | 10s |
| 轮询取码-资源方9 | poll | 9 | 10s |
| 轮询取码-资源方12/13/17/18 | poll | 12,13,17,18 | 10s |
| 过期订单处理 | expire | 全部 | 60s |

## 3. 任务数据结构

### task_config（任务配置表）

| 字段 | 说明 |
|---|---|
| id | 任务 ID |
| name | 任务名称 |
| task_type | `poll` 轮询取码 / `expire` 过期订单处理 |
| source_types | 资源方 ID，逗号分隔，如 `3,4,11` |
| interval_sec | 执行间隔（秒） |
| period_valid | 订单时间窗口（秒）。poll：取多长时间内的未完成订单；expire：订单多久没结果判定过期 |
| concurrency | 单任务并发上限（0 = 用全局默认 `per_source_concurrency`） |
| status | 1 启用 / 2 停用 |
| is_empty_log | 无订单时是否写运行日志：1 写 / 2(或 0) 不写。关闭后没捞到订单的执行不会写 task_run_log（执行出错时始终记录），避免日志刷屏 |
| last_run_at | 上次执行时间 |
| next_run_at | 下次应执行时间（调度依据） |
| remark | 备注 |

### task_run_log（运行记录表）

每次执行（自动或手动）写一条：任务名、资源方、本次捞到订单数 `found_num`、处理成功 `success_num`、失败 `fail_num`、耗时 `cost_millis`、错误信息 `error`、触发方式 `trigger_type`（1 自动 / 2 手动）。

例外：`found_num = 0` 且任务 `is_empty_log ≠ 1` 且执行无错误时**不写**记录。

## 3.1 取码响应日志（channel_config.is_fetch_log）

渠道（资源方）级开关，在「系统管理 → 渠道配置」编辑渠道的"记录取码日志"：

- 开启（1）：该渠道的订单每次请求资源方取码接口后，把**原始返回**写入文件，便于排查资源方接口异常
- 关闭（2，默认）：不写

文件位置（`log` 为 config.yaml 的 `log_dir`，默认 `./log`）：

```
log/fetch/YYYYMMDD/app_api_<资源方ID>.log
```

每行格式：`[时间] source_task_id=xxx task_id=xxx req=<请求URL，不含密钥> resp=<原始返回JSON/文本> err=<失败原因，成功为空>`

> `req=` 目前仅资源方18记录（取码 URL 无密钥，密钥经 sha256 放请求头），资源方报参数错误
> （如 a=1002 参数错误）时直接对照 URL 里的 id/order_id 排查。

> 开关改动最长 3 分钟内在 sms-api 生效（sms-api 本地缓存 180s），poller 侧下次取码立即生效。

### 渠道配置 redis 同步（两个键，改渠道必须同步）

渠道配置在 redis 里有两个键，消费方不同，后台所有改渠道的入口都必须同时刷新：

| 键 | 消费方 | 内容 |
|---|---|---|
| `sms:channel_config` | 本后台 poller 取码、渠道余额同步（`GetRedisChannelConfig`） | 全部启用渠道（status=1）的 map |
| `sms:channel_map:{渠道ID}` | sms-api 取号/取码（`GetChannelByID`，含渠道启停判断、is_fetch_log 开关、限号产品） | 单渠道配置（不限 status，禁用也覆盖写入） |

后台改渠道入口（channelAdd/channelDel/setChannelLimit/setCountryPrice/setCountry、check_channel_limit 定时任务）
统一走 `ordersvc.SyncRedisChannelConfig` + `ordersvc.SyncRedisChannelConfigByChannelID`（对齐 PHP 的
`syncRedisChannelConfig` + `syncRedisChannelConfigByChannelId`）。

**教训**：Go 版重构初期漏了单渠道键同步，sms-api 读到的是第一次访问时反写的旧值（redis 永不过期），
表现为"渠道禁用了还能取号、新渠道开了取不到号（未接入用户渠道配置时）、is_fetch_log 开了 sms-api 不记日志"。
sms-api 侧是 本地缓存(180s) → redis(永不过期) → DB 反写 三级缓存，redis 键被刷新后最长 180s 全量生效。

### 资源方18：过期前最后一分钟取码日志（无条件记录）

无论渠道取码日志开关是否开启，资源方18的订单进入**过期前最后一分钟**（剩余有效期 ≤60 秒，
含过期后等待过期任务执行的空窗期）后，每一次取码请求的原始返回和请求参数（`req=` 完整 URL，
不含密钥）都会写入 `log/fetch/YYYYMMDD/app_api_18.log`，行首带 `expire_last_minute=1 remain=<剩余秒数>`。
拿订单 task_id 查这个文件即可区分两种"没取到码"：

- 文件里**没有**该订单的记录 → 订单在过期前最后一分钟根本没被取码（查任务是否启用/窗口/调度）
- 记录里 `req=` 的 `id=` 为空、err=渠道配置缺失 → 订单所属渠道被禁用/删除或配置未同步，
  poller 拿不到渠道凭据（不再请求资源方，直接失败；曾表现为资源方返回 `{"a":"1002"}` 参数错误）
- 记录里 `resp` 一直没有验证码字段 → **资源方到点未来码**
- 记录里 `resp` 已有验证码但订单最终没码 → 看是否有 `fetch_ok_update_fail` 行：
  已取到码但订单更新失败（`vcode=xxx err=<失败原因>`），按 err 排查数据库/事务问题

> 注意：任务管理页"运行记录"（task_run_log）查不到不代表任务没执行，它只是 DB 记录；
> 想确认任务是否执行可临时打开任务的"无单记日志"开关，或直接看服务器日志文件。

## 4. 执行流程

### 4.1 调度循环（默认每 1 秒一轮）

```
扫描 task_config 中 status=1 的任务
    │
    ├─ next_run_at > now ──→ 跳过（未到时间）
    │
    ├─ UPDATE task_config SET next_run_at = 本任务错开后的下一时刻
    │   WHERE id = ? AND next_run_at = 原值      ← 原子抢占
    │   （影响行数 0 = 被别的实例抢走，跳过；多实例部署安全）
    │
    ├─ 内存 running 标记防重入（上一轮没跑完则跳过）
    │
    └─ 异步 goroutine 执行 execTask，并更新 last_run_at
```

> 执行时刻错开（防同刻并发）：poll/expire 任务触发后，next_run_at 锚定在
> 「间隔网格 + 任务ID偏移」上（offset = task_id % interval_sec）。例如 5 条 10 秒
> 取码任务（id 3~7）分别在每 10 秒的 :03、:04、:05、:06、:07 触发，彼此错开 1 秒以上，
> 不会同一时刻一起抢数据库连接/协程。cron 任务保持自身计划时刻（每日固定时刻）不变。
> 服务启动时还会幂等重排一次已有 poll/expire 任务的 next_run_at（旧数据同相会自动愈合）。
>
> 注意：scheduler_refresh_interval 必须小于错开粒度（默认 1 秒）。若配成 10 秒，
> 错开的任务会重新落入同一个扫描 tick 同时触发，错开失效。

### 4.2 poll 任务（轮询取码）

```
1. 按时间窗口查询订单：status=0（获取中）、create_time ∈ [now-period_valid, now]、
   source_type ∈ 任务的资源方列表，跨月分表 order_YYYYMM 逐个查（不存在的分表跳过），
   单表上限 5000 条
2. 生产者阶段（高并发，只发 HTTP 不碰数据库）：
   每个订单一个协程：
     - 先抢全局信号量 globalSem（默认 500）
     - 再抢所属资源方信号量 srcSem（默认 100/资源方，等待 30 秒超时自动放弃）
     - 调用资源方接口取验证码（带连接池/DNS 缓存的 HTTP 客户端）
     - 失败：只写日志（含失败原因），不回调客户
     - 成功：订单 + 验证码放入管道 itemCh（缓冲 1000）
3. 消费者阶段（固定并发，保护数据库）：
   order_workers 个（默认 10）worker 从管道取订单，
   逐个执行 ordersvc.HandleOrder（事务 + 行锁）：
     - 回写 order 表 phone_code 字段
     - 扣减/返还用户积分流水
   客户通过 API 服务（swoole_server/golang）自助查询订单验证码，无任何回调
4. 全部完成后写 task_run_log
```

生产者/消费者分离的原因：取码订单多时，如果每个取码协程直接开事务处理订单，
会产生几百个并发事务，数据库连接耗尽、用户积分行锁互等。管道模型把数据库并发
固定为 `order_workers` 个，取码并发再高数据库也稳。

### 4.3 expire 任务（过期订单处理）

```
1. 查询窗口 [now-period_valid-180, now-period_valid] 内 status=0 的订单
2. 二次过滤：create_time + period_valid <= now 才真正过期
3. 过期订单进管道，由同一组 worker 执行 HandleOrder（task_status=2，返还积分）
```

## 4.1 漏码兜底（取码留痕 + 过期前补回）

背景：曾出现"资源方已返回验证码但系统没更新到订单"的漏码（如响应字段类型与判定不符，
`a="1001"` 字符串被 `mapInt` 判为业务码异常丢弃）。除修复判定逻辑外，增加最终兜底：

```
1. 取到验证码的瞬间双路留痕（在订单更新之前，与更新成败无关）：
   - DB 表 code_recover（task_id 唯一，重复取到覆盖最新值，启动时自动建表）
   - 本地文件 log/recover/YYYYMMDD/app_recovered.log（DB 故障窗口的唯一依据）
2. 过期订单处理任务（60s）与过期订单修复 cron（20min）执行前，
   先按 task_id 批量查留痕（DB 优先，未命中扫近2天文件）
3. 有留痕的订单不再过期，改为按完成结算（task_status=1，is_expired=1 标记过期后拿到码），
   无留痕的订单才正常过期返还积分
```

要点：
- 留痕只依赖"取到码"这一事实，资源方18"过期前最后一分钟无条件记日志"的定位是排查依据，
  本机制是补救手段，两者互补
- 补回走 HandleOrder 同一事务（订单状态 + order_before + 积分 + redis），
  与正常取码成功的结算路径完全一致
- 留痕保留 7 天自动清理（表按 fetch_time，文件按目录日期），过期任务每轮顺手执行
- 补回日志在 `log/YYYYMMDD/app_expire.log`，关键词"过期前补回验证码"
- 多实例部署安全：补回与正常结算都走 `status=0` 守卫的 UPDATE，并发下只有一个成功

## 5. 管理 API

路由前缀 `/api`，需登录 token：

| 接口 | 说明 |
|---|---|
| POST /task/list | 任务列表。参数：page/size/status/task_type/name |
| POST /task/update | 更新任务。参数：id + 任意要改的字段（name/interval_sec/period_valid/concurrency/status/source_types）。**改 interval_sec 会同时把 next_run_at 重置为当前时间，立即生效** |
| POST /task/trigger | 手动触发一次。参数：task_id（任务正在执行时会拒绝） |
| POST /task/logs | 运行记录。参数：page/size/task_id（可空查全部） |

对应后台页面：配置管理 → 任务管理（列表 / 编辑 / 手动触发 / 运行记录四个按钮权限）。

## 6. 配置项（config.yaml）

```yaml
poller:
  global_concurrency: 500        # 全局取码并发上限（信号量）
  per_source_concurrency: 100    # 单资源方并发上限
  period_valid: 360              # 轮询订单时间窗口（秒），默认 6 分钟
  period_valid_source_one: 330   # 资源方 1/10 的窗口
  scheduler_refresh_interval: 1  # 调度器扫描间隔（秒），须小于任务错开粒度，否则同间隔任务会同一 tick 触发
  order_workers: 10              # 订单处理 worker 数 = 数据库并发事务上限
  fetch_window_extra: 90         # 取码窗口在 period_valid 后再向后延长秒数，覆盖"到期~过期任务执行"空窗期，0=默认90

expire:
  order_expire_seconds: 360      # 订单过期判定时间（秒）
```

注意区分两组时间：`poller.period_valid` 是"取码任务捞多久内的订单"，`expire.order_expire_seconds` 是"多久没取到算过期"。两者都作用于订单生命周期但互不影响。

## 7. 常见问题

**改了任务间隔要重启服务吗？**
不需要。调度器每 10 秒从数据库重新读任务，`interval_sec` 保存后立即按新间隔调度；接口还会把 `next_run_at` 重置为当前时间，下一次扫描就会执行一次。

**停用任务后会怎样？**
`status=2` 后调度器直接跳过；正在执行中的那一轮会正常跑完（不会中途杀掉）。

**任务显示"上一轮尚未结束"？**
单轮处理超过间隔时间（如订单量太大）。可调大该任务的 `interval_sec`，或调大 `order_workers`/`global_concurrency` 缩短单轮耗时。任务永远不会因为超时而中断，只会跳过下一轮的叠加触发。

**多实例部署会重复执行吗？**
不会。触发前用 `UPDATE ... WHERE next_run_at = 原值` 原子抢占，只有一个实例抢得动；内存 running 标记兜底防同实例重入。

**资源方接口扛不住怎么降并发？**
优先把该资源方所在任务的 `concurrency` 调小（单任务级），其次调全局 `per_source_concurrency`（需重启）。

**task_run_log 会一直涨吗？**
会，每次执行一条。关闭任务的"无单记日志"开关后，没捞到订单的执行不会写记录，量能减大半。仍需定期清理：
`DELETE FROM task_run_log WHERE create_time < UNIX_TIMESTAMP() - 30*86400;`

**资源方接口请求不通/报错了，去哪看？**
有记录。取码请求失败（DNS 解析超时、连接失败、业务码异常）都会写服务器日志文件
`log/YYYYMMDD/app_poller.log`（过期处理失败在 `app_expire.log`），内容含任务名、source_task_id、task_id、source_type 和失败原因。
想连资源方返回内容一起看：打开该渠道"记录取码日志"开关，返回原文在 `log/fetch/YYYYMMDD/app_api_<资源方ID>.log`。
