# SnowflakeSMS Go 版（接码平台后台）

由 ThinkPHP8 + Swoole 重构而来的 Go + Gin 实现。前后端分离，前端为 `SnowflakeSMSFront`（Vue3 + ElementPlus），接口路径与返回结构与 PHP 版完全兼容。

## 相对 PHP 版的核心改进

### 1. 高并发 HTTP 客户端（`internal/httpx`）—— 解决 DNS 解析超时
原 PHP + Swoole 方案下，每次 cURL 请求都独立做 DNS 解析，高并发时本机 DNS 解析超时，大量请求发不出去。Go 版：
- **DNS 缓存**：自定义 `DialContext`，域名解析结果缓存 300 秒（可配），命中缓存直接拨号，彻底消除重复 DNS 查询；解析失败时兜底复用旧缓存，避免 DNS 单点抖动直接打挂请求。
- **连接池复用**：单主机最多 128 个空闲连接（可配），长连接复用，免重复 TCP/TLS 握手。
- **分层超时**：拨号 3s / TLS 3s / 总超时 8s，与原版 cURL 对齐。
- 支持渠道级出口 IP 绑定（`curl_ip`，按 IP 缓存独立客户端）；试点资源方18把 curl_ip 当
  **出口绑定池**用（逗号分隔的本机网卡IP，逐连接轮询绑定源地址，本机多网卡出口、非远程代理），
  见 `internal/provider/egress.go`。

### 2. 协程化验证码轮询（`internal/service/poller`）—— 替代 Swoole 协程 + crontab
- **生产者-消费者管道模型**（对齐原 PHP `Coroutine\Channel` 设计）：
  - 生产者：每个轮询周期内的订单以 **Go 协程并发**请求资源方接口（只做 HTTP，不碰数据库）；
  - 消费者：取到验证码的订单进入**有界管道**，由固定数量（`poller.order_workers`，默认 10）的 worker 消费执行订单事务。
- **双层信号量限流**（生产者侧）：全局并发上限（默认 500）+ 单资源方并发上限（默认 100），防止协程风暴。
- **数据库保护**：并发事务数 = worker 数（默认 10），不会随订单量膨胀；MySQL 连接池上限 100 仅作为兜底。原 PHP 把 ORM 操作放协程外串行处理正是为此，Go 版用 worker 池等价实现且吞吐更高。
- 拿到验证码后走统一订单处理（事务：订单状态 + order_before + 积分扣减 + 消费日志 + Redis 同步），验证码回写订单表 `phone_code` 供客户 API 查询；**不回调客户**。

### 3. 任务调度管理器 —— 替代"每个资源方一条 10 秒定时任务"
任务统一存储在 `task_config` 表（首次启动自动建表并写入默认任务），调度器按各任务自身间隔触发，支持：
- 任务级启停、执行间隔、订单时间窗口、并发上限全部**在线配置，即时生效**（无需改 crontab、无需重启）
- 手动触发执行、运行记录查询（`task_run_log` 表）
- 防重入：上一轮未执行完自动跳过
- 多实例部署安全：基于 `next_run_at` 原子抢占

管理接口：`POST /api/task/list | /api/task/update | /api/task/trigger | /api/task/logs`

## 快速开始

```bash
# 配置（MySQL/Redis/端口等）
vim config/config.yaml

# 构建 & 运行
go build -o sms-server.exe ./cmd/server
./sms-server.exe
```

默认监听 `:8080`。健康检查 `GET /health`。

## 配置说明（config/config.yaml）

| 段 | 关键项 | 说明 |
|---|---|---|
| mysql | host/port/database/username/password | 数据库连接（默认 127.0.0.1:3306 sms_api root/root） |
| redis | host/port/password | 缓存（默认 127.0.0.1:22379，对齐原 PHP 配置） |
| http | timeout/dns_cache_ttl/max_idle_conns_per_host | 资源方请求客户端参数 |
| poller | global_concurrency/per_source_concurrency/period_valid | 轮询引擎限流与窗口 |
| expire | order_expire_seconds | 订单过期时间（默认 360s） |

## 目录结构

```
cmd/server/main.go          入口：装配 DB/Redis/轮询引擎/HTTP
internal/
  config/                   YAML 配置加载
  core/                     统一返回(result/tips/data)、错误码、文件日志
  database/                 MySQL(gorm) + Redis(go-redis) + 键模板(redis_kmap)
  httpx/                    ★ 高并发 HTTP 客户端（DNS 缓存 + 连接池）
  provider/                 18 个资源方 API 适配器（api_one ~ api_eighteen）
  model/                    表结构模型
  service/
    ordersvc/               订单核心：handleOrder 事务、积分、Redis 同步、验证码提取
    poller/                 ★ 轮询引擎 + 任务调度器 + 过期任务
  api/
    middleware/             sign 校验、JWT token 校验
    handler/                管理接口（login/user/roles/channel/order/recharge/task/...）
    router/                 路由注册
```

## 接口兼容说明

- 后台接口：`POST /api/...`，返回 `{"result":0,"tips":"success","data":..., "total":n}`，token 放在 header `token`。
- 登录/验证码：`/api/login/login`、`/api/login/refreshCode`（sign 校验：header `appkey/t/sign`，sign=md5("appKey={appKey}t={t}{security}")）。
- 资源方回调：`POST /api/sms/smsCallBack`（参数 code/msg/taskstatus/taskid/vcode/phone）。
- 分月订单表 `order_YYYYMM` 的遍历查询、redis 键名（`sms:*`）均与原 PHP 一致，可与原系统共存/灰度切换。

## 与原 PHP 版的行为差异

1. 验证码图形校验改用 `captcha_id` Cookie 传递（原 PHP 用 Session），前端无需改动（浏览器自动带 Cookie）。
2. 密码哈希沿用 bcrypt，与原 `password_hash` 字段完全兼容（存量用户可直接登录）。
3. `ChannelScoreService`（渠道余额同步）在原仓库中缺失，Go 版按各资源方余额接口补齐（`channelscore.go`），并发同步。
4. 脚本超时自动 reload、日志文件定时删除等运维脚本未移植（Go 版无 Swoole 常驻进程问题）；超时记录仍写入 `task_run_log`。
5. 客户侧开放 API（getPhone/getCode）不在本后台项目范围内（原 PHP 后台同样没有）。
6. **任何情况下都不回调客户**：客户通过 API 主动查询验证码（API 服务在 `swoole_server/golang`），取码任务/资源方回调成功时只把验证码回写订单表 `phone_code` 字段并同步 Redis，失败只写日志（含失败原因：HTTP 错误 / 业务码 / 协议原文）。原 PHP 的客户回调机制（`SendCallback`/`is_callback`/`API_ORDER_CALLBACK`）已全部移除。

## 已验证

- `go build ./...` / `go vet ./...` 通过
- 实际启动联调：MySQL 读写、任务自动调度与手动触发、订单列表/用户列表/角色/参数/渠道接口、过期订单全事务处理（状态流转 + 积分返还）、轮询取码全链路（查询→协程取码→统一处理）
