# sms-api Go 版（PHP+Swoole 重构）

接码平台转发服务：客户请求 → 本服务 → 18 家上游资源方（TG/WhatsApp 等验证码号码），
支撑峰值 10 万 QPS 为目标的重构版本。

## 一、为什么 Go 单进程可以替代原来的 3 个 httpServer 进程

PHP+Swoole 开 3 个端口（8818/8858/8868）是因为单进程 worker 数有限、靠多进程堆并发。
Go 的 goroutine 是廉价协程，**单进程即可轻松承载数十万并发连接**，因此：

- 默认配置仍保留多端口监听（`server.ports: [8818, 8858, 8868]`），同一个进程监听全部端口，
  行为与原来完全一致（LB 轮询多端口、客户无感）。
- 需要水平扩展时，`server.reuse_port: true` + 多进程（或 systemd 多实例），
  内核级负载均衡，比 PHP 多进程方案更强。
- 原来跨进程不共享的 Swoole\Table，在 Go 版里变成进程内本地缓存（`internal/cache`），
  读取零网络开销，这是比 PHP 版更大的提速点。

## 二、10 万 QPS 架构要点

| 环节 | PHP 版 | Go 版 |
|---|---|---|
| 框架 | Swoole 多进程+协程 | fasthttp + goroutine，零 CGo、零 GC 压力（对象池复用 Request/Response） |
| 用户/渠道/价格配置 | Swoole Table(2~3min) → Redis → DB | 分片本地缓存(TTL 同 PHP) → Redis → DB，热路径纯内存 |
| 请求统计 | Table 自增，task 进程管道批量刷 Redis | 原子计数器，后台协程每 60s 管道批量刷（批量 1000），Redis 写入量降为原来的 1/N |
| 积分冻结 | SET NX EX 5 锁 + 读 + 写（3~5 次 Redis 往返） | **Lua 脚本一次原子完成校验+冻结**，无锁无竞争 |
| 扣款结算 | SELECT ... FOR UPDATE + 事务 | 条件 UPDATE（`WHERE integral >= ?` 看影响行数）+ 事务，热点行无锁等待 |
| 日志 | file_put_contents 同步写 | 异步队列批量落盘，不阻塞业务 |
| 提前拿号限速 | Redis 计数（2 次往返/请求） | 进程内分桶限流器，零网络开销 |

实测（本地 mock 资源方）：见 README 末尾压测记录。

## 三、转发链路优化（客户要求及时返回）

1. **连接池**：按 (协议, 域名, 端口, 出口维度) 复用 `fasthttp.HostClient`，长连接保活，
   避免每请求 TCP+TLS 握手（TLS 握手在高并发下是 CPU 大头）。出口维度 = 本地绑定 IP 或出口代理地址。
2. **超时控制**：拨号 3s、单请求按资源方配置 10~30s（与 PHP 一致），`DoTimeout` 强约束。
3. **熔断 + 并发闸门**：每个资源方独立熔断器（连续 5 次失败断开 5s）+ 在途请求上限
   （`max_inflight_per_source`，默认 2000），上游抖动时快速失败，保护本机文件描述符与上游。
4. **出口 IP 绑定池**：渠道表 `curl_ip` 字段为逗号分隔的多个**本机网卡IP**（不带端口）。
   试点资源方（18）配置了 curl_ip 时，请求按轮询绑定池中一个IP作为源地址（本机多网卡出口，
   非远程代理）；池按 curl_ip 原文缓存、轮询序列共享，每个绑定IP独立池化连接。未试点的
   资源方保持原语义：curl_ip 绑定单个本地网卡地址发起请求（对齐 PHP bind_address）。
   curl_ip 配置非法（非纯 IP）时请求直接报错，不静默退化为默认网卡。
5. 推荐演进（未实现，视业务需要）：对时延敏感的资源方启用 HTTP/2、请求合并。

## 四、DNS 解析超时问题的治理（需求 4）

PHP 版每次 curl 都走系统 resolver，高并发下产生 resolver 风暴导致大量解析超时。Go 版：

1. **本地 DNS 缓存**（`internal/upstream/client.go` 的 `dnsCache`）：每个域名解析结果
   缓存 5 分钟（可配），高并发下 resolver 压力降为原来的 1/数万；解析失败按 IP 轮询重试。
2. 多数资源方用的是**固定 IP**（如 `http://18.180.2.120:4631`），天然无 DNS 问题；
   域名型资源方建议同时在操作系统层加固：
   - Linux：部署 `dnsmasq`/`systemd-resolved` 本地缓存，或把资源方域名写入 `/etc/hosts`；
   - 增大 `net.ipv4.ip_local_port_range`、`nf_conntrack_max`；
   - `resolv.conf` 配置 2 个以上可用 nameserver，避免单点。
3. 拨号超时 3s 与请求超时分离，解析慢不再拖垮整个请求。

## 五、MySQL / Redis 高并发优化（需求 5）

**Redis**
- go-redis 连接池按 `QPS × RTT` 估算配置（默认 200），单实例足够支撑 10 万 QPS 的短命令。
- 积分校验/冻结走 Lua 原子脚本（`internal/store/redis.go`），消除锁竞争。
- 统计/延迟类计数全部批量管道刷（`SyncCounters`），写放大可控。
- 建议：Redis 开启 `maxmemory-policy allkeys-lru` 之外的持久化按业务容忍度选择；
  本服务所有 Redis 数据均可重建，可用哨兵/集群做主从+自动切换。

**MySQL**（真正的写入瓶颈在成功订单）
- 连接池默认 100（对齐 PHP），`ConnMaxIdleTime` 必须 **小于服务端 wait_timeout**，
  否则高峰后会拿到被服务端掐断的连接（本次重构已内置 45s，并加了事务重试兜底）。
- 扣款用条件 UPDATE 代替 `FOR UPDATE`；订单状态流转用 `WHERE status=0` 条件更新天然防重。
- 月分表（`order_yyyymm`）保留；建议补充：
  1. `task_id` 唯一索引（防重 + 查询）；
  2. 历史表定期归档到 ClickHouse/TiDB 做报表；
  3. 读写分离：本服务全是写，报表查询走从库。
- 10 万 QPS 下若成功订单量极大，order 表可再按 user_id 分库，或先落 Redis 队列异步批量 INSERT
  （积分一致性已由 Redis Lua 保证，DB 仅作账单）。

## 六、运行

```bash
cd golang
go build -o sms-api ./cmd/server

# 生产（配置文件见 configs/config.yaml）
./sms-api -conf configs/config.yaml

# 联调/压测（注册 mock 资源方 source_type=99，可模拟上游延迟）
./sms-api -conf configs/config.yaml -mock -mock-delay 50ms

# 平滑停止：SIGINT/SIGTERM，停止前自动把统计计数刷入 Redis
```

接口与 PHP 版完全兼容（路由 `/api/open_api/{getPhone|getCode|release|userInfo|getPrice}`，
也兼容 registerApi/smsApi 命名），管理端点：
- `GET /stats_check` 运行状态
- `GET /task/sync` 立即同步统计数据到 Redis（对齐 PHP Task）

## 七、与 PHP 版的已知行为差异（均建议采纳）

1. **资源方 6 取码修复**：PHP 里 source_type=6 的取码误用了资源方 7 的客户端（线上 bug），Go 版已修正。
2. **低余额下单锁**（`order_add_{uid}`）：PHP 用其串行化低余额用户下单；Go 版 Lua 原子冻结已保证
   不超扣，锁仅起"限流"作用，故移除，低余额用户并发不再被误拒。
3. `is_mark` 预检的 `SET NX` 锁同理移除，Lua 校验语义等价且并发下不误杀。

## 八、压测记录（2026-10-29 本机冒烟）

- 环境：Windows 10 / Go 1.26 / phpEnv 本地 MySQL 8.0 / Redis 5，mock 资源方（即时返回）
- 500 并发 × 3 万请求：**4033 QPS，99.2% 成功**（少量失败为测试用户余额耗尽，业务正确行为）
- 1000 并发 × 5 万请求：峰值 5047 QPS
- 数据一致性：订单/预扣款/积分/冻结积分全链路核对无误；统计管道批量刷 Redis 正常
- 排查过程中发现并解决的环境问题（对生产 MySQL 同样重要）：
  1. `max_connections` 太小会直接报 Error 1040；
  2. `innodb_flush_log_at_trx_commit=1` + `sync_binlog=1` 每次事务 2 次 fsync，
     高并发下把写入压到几十 QPS——写密集业务建议 `2` + `0`（或组提交）；
  3. 应用连接池 `ConnMaxIdleTime` 必须小于服务端 `wait_timeout`，否则高峰后拿到死连接
     （Go 版已内置 45s + 事务开始重试兜底）。
