# SnowflakeSMS Go 版 部署文档（Windows 打包 → Linux）

## 1. 部署架构

```
用户浏览器
    │
    ▼
Nginx (80/443)
    ├── 前端静态资源  dist-5SMS/          （后台管理页面）
    ├── /app-prod/* ──► Go 服务 :8080      （后台 API + 轮询引擎，内网）
    └── /storage/*  ──► 上传文件目录        （号码池导入文件等）
    │
MySQL 127.0.0.1:3306 库名 sms_api
Redis 127.0.0.1:22379                       （订单缓存，配置见 config.yaml）
```

Go 服务是单一二进制（`sms-server`），内部包含：后台管理 API、验证码轮询引擎（生产者-消费者管道模型）、任务调度器、资源方回调接收。**不需要 Nginx 反代 PHP、不需要 Swoole、不需要 crontab**。

## 2. Windows 上打包

### 2.1 编译 Linux 后端二进制

在 `D:\wwwroot\5s\Fangyuan\SnowflakeSMSGo` 下用 Git Bash 执行：

```bash
cd /d/wwwroot/5s/Fangyuan/SnowflakeSMSGo

# 交叉编译 Linux 64 位（纯 Go 实现，CGO 关闭，无依赖；-trimpath 去除编译机路径信息）
GOOS=linux GOARCH=amd64 CGO_ENABLED=0 go build -trimpath -o sms-server ./cmd/server
```

产物：`sms-server`（单文件，无动态库依赖，`ldd` 显示 not a dynamic executable）。

> 如果服务器是 ARM64（如阿里云倚天/华为鲲鹏）：`GOARCH=arm64`。
> 编译后可在 Git Bash 里用 `file sms-server` 确认输出 `ELF 64-bit LSB executable, x86-64`。

### 2.2 构建前端

在 `D:\wwwroot\5s\Fangyuan\SnowflakeSMSFront` 下：

```bash
# 确认 .env.production 中 VITE_API_URL = '/app-prod'（nginx 反代前缀，勿改）
npm run build
```

产物：`dist-5SMS/` 目录。

### 2.3 准备配置文件

按线上环境修改 `config/config.yaml` 后，与二进制一起打包。**重点检查**：

```yaml
mysql:
  host: 127.0.0.1        # 线上 MySQL 地址
  port: 3306
  database: sms_api
  username: root         # 线上账号
  password: root         # 线上密码（必须改）
redis:
  host: 127.0.0.1
  port: 22379            # 线上 Redis 端口
  password: "Asd@123456" # 线上密码
app:
  port: 8080
```

### 2.4 打包

```bash
cd /d/wwwroot/5s/Fangyuan/SnowflakeSMSGo
mkdir -p release/snowflake-sms
cp sms-server config/config.yaml release/snowflake-sms/
mkdir -p release/snowflake-sms/public/storage   # 上传文件目录（可访问 /storage/*）
cd release
tar -czf snowflake-sms-linux-amd64.tar.gz snowflake-sms
```

前端单独压缩：`tar -czf dist-5SMS.tar.gz -C /d/wwwroot/5s/Fangyuan/SnowflakeSMSFront dist-5SMS`

## 3. 上传到 Linux

```bash
scp snowflake-sms-linux-amd64.tar.gz root@服务器IP:/opt/
scp dist-5SMS.tar.gz root@服务器IP:/opt/
```

## 4. Linux 部署

### 4.1 解压安装

```bash
ssh root@服务器IP
cd /opt
tar -xzf snowflake-sms-linux-amd64.tar.gz
tar -xzf dist-5SMS.tar.gz
mv dist-5SMS /opt/www/dist-5SMS        # 前端目录，nginx 指向这里
chmod +x /opt/snowflake-sms/sms-server
```

最终目录：

```
/opt/snowflake-sms/
├── sms-server            # Go 二进制
├── config.yaml           # 配置（从 config/config.yaml 移上来，见 4.3 启动参数）
└── public/storage/       # 上传文件（号码池导入等）
/opt/www/dist-5SMS/       # 前端
```

### 4.2 数据库准备

1. 新建库（如不存在）：`CREATE DATABASE sms_api DEFAULT CHARACTER SET utf8mb4;`
2. 导入表结构：项目根目录的 `sms_api_new.sql`（原 PHP 项目的完整建表 SQL）。
3. **确保当月订单分表已存在**（如 `order_202610`）。分表由客户取码 API 服务（`swoole_server/golang`）在下单时自动创建；本后台服务不建分表。若分表缺失，轮询任务会报 `Table 'sms_api.order_xxx' doesn't exist` 并跳过该轮，属于提示性错误，表建好后自动恢复。

首次启动时 Go 服务会自动建 `task_config`、`task_run_log` 两张表，并写入 8 条默认任务（7 条取码 + 1 条过期处理），无需手工初始化。

### 4.3 systemd 常驻（推荐）

`/etc/systemd/system/sms-server.service`：

```ini
[Unit]
Description=SnowflakeSMS Go Admin Server
After=network.target mysql.service redis.service

[Service]
Type=simple
WorkingDirectory=/home/wwwroot/Fangyuan/GinAdmin
ExecStart=/home/wwwroot/Fangyuan/GinAdmin/sms-server -c /home/wwwroot/Fangyuan/GinAdmin/config/config.yaml
Restart=always
RestartSec=5
# 高并发取码需要大量 socket/文件描述符
LimitNOFILE=65535

[Install]
WantedBy=multi-user.target
```

> 注意：服务默认读取 `./config/config.yaml`（相对工作目录），`-c` 可指定绝对路径；
> `log_dir: ./log` 也是相对工作目录，日志会写到 `/opt/snowflake-sms/log/YYYYMMDD/`。

```bash
systemctl daemon-reload
systemctl enable --now sms-server
systemctl status sms-server        # 查看状态
journalctl -u sms-server -f        # 查看启动日志
```

### 4.4 Nginx 配置

`/etc/nginx/conf.d/sms-admin.conf`：

```nginx
server {
    listen 80;
    server_name 你的域名;

    # 前端静态资源
    root /opt/www/dist-5SMS;
    index index.html;

    # 后台 API：/app-prod/* 反代到 Go 服务（与前端 .env.production 的 VITE_API_URL 对应）
    location /app-prod/ {
        proxy_pass http://127.0.0.1:8080/;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_read_timeout 60s;
    }

    # 资源方回调接口（若资源方直接回调该域名，开放；否则可只留内网）
    location /api/sms/smsCallBack {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    }

    # 上传文件（号码池导入文件下载/预览）
    location /storage/ {
        alias /opt/snowflake-sms/public/storage/;
    }

    # 前端路由 history 模式回退
    location / {
        try_files $uri $uri/ /index.html;
    }
}
```

```bash
nginx -t && systemctl reload nginx
```

> HTTPS：有域名证书时在同一个 server 块加 `listen 443 ssl;` 及证书配置即可，Go 服务无需改动。

### 4.5 防火墙与安全组

```bash
# 只对外开 80/443，Go 服务 8080 保持内网
firewall-cmd --permanent --add-service=http
firewall-cmd --permanent --add-service=https
firewall-cmd --reload
```

云服务器（阿里云/腾讯云等）还要在安全组放行 80/443，**不要放行 8080**。

## 5. 启动验证

```bash
# 1. 健康检查
curl http://127.0.0.1:8080/health
# 期望: {"status":"ok"}

# 2. 登录后台页面，确认左侧菜单"配置管理 → 任务管理"可见
# 3. 任务管理页应显示 8 条任务，几秒后"运行记录"有自动执行记录

# 4. 确认调度器在跑（每 10 秒一轮）
ls /opt/snowflake-sms/log/$(date +%Y%m%d)/
# 应持续生成 app_poller.log / app_expire.log

# 5. MySQL 确认
mysql -uroot -p sms_api -e "SELECT task_name,found_num,success_num,fail_num,create_time FROM task_run_log ORDER BY id DESC LIMIT 5;"
```

## 6. 常用运维命令

```bash
systemctl restart sms-server                    # 重启（改配置后）
systemctl stop sms-server                       # 停止
journalctl -u sms-server -f                     # 实时日志（启动/HTTP访问）
tail -f /opt/snowflake-sms/log/$(date +%Y%m%d)/app_poller.log   # 取码明细
tail -f /opt/snowflake-sms/log/$(date +%Y%m%d)/app_expire.log   # 过期处理明细
mysql ... "UPDATE task_config SET status=2 WHERE id=3;"         # 也可直接改库启停任务
```

发版升级：重复第 2、3 步，替换 `/opt/snowflake-sms/sms-server` 后 `systemctl restart sms-server` 即可，数据库结构变更会自动 AutoMigrate（仅 task_config / task_run_log）。

## 7. 常见问题

| 问题 | 排查 |
|---|---|
| 启动报 `连接 MySQL 失败` / `MySQL ping 失败` | config.yaml 的 MySQL 账号密码/地址与线上一致（注意：堆栈里显示 `D:/wwwroot/...` 路径是正常的，那是编译时嵌入的路径信息，可用 `-trimpath` 去除，与运行环境无关）；MySQL 是否监听 127.0.0.1 以外地址需改 bind-address 和账号 host |
| `dial tcp 127.0.0.1:22379: connect refused` | Redis 未启动或密码不对；Go 版 Redis 只做缓存，断连会降级打日志，不影响主流程但性能下降，应尽快恢复 |
| 任务全停、run_log 无新增 | `SELECT * FROM task_config` 确认 status=1、`next_run_at` 是否小于当前时间戳；`systemctl status sms-server` 确认进程存活 |
| 取码日志大量 `dns lookup ... failed` | 资源方域名解析失败，检查服务器 DNS（/etc/resolv.conf）与出口网络；httpx 有 DNS 缓存与失败兜底，网络恢复后自动恢复 |
| `Table 'sms_api.order_xxx' doesn't exist` | 当月订单分表未建，由取码 API 服务自动创建；也可手工 `CREATE TABLE order_2026xx LIKE order_202505;` |
| 前端页面空白/404 | nginx root 是否指向 dist-5SMS；`try_files ... /index.html` 是否配置 |
| 前端能开但接口 404 | 前端必须是用 `.env.production`（VITE_API_URL=/app-prod）构建的；nginx `location /app-prod/` 的 `proxy_pass` 末尾带 `/`（去掉前缀）|
| 高并发下文件描述符耗尽 | systemd 已配 `LimitNOFILE=65535`；用 `cat /proc/$(pidof sms-server)/limits` 确认 |
| 时间不同步导致签名过期 | `timedatectl` 确认 NTP 同步，后台接口签名有 60 秒有效期 |

## 8. 性能参考（调优入口）

都在 `config/config.yaml`，改完 `systemctl restart sms-server` 生效：

- `poller.global_concurrency`：取码协程全局上限（默认 500）
- `poller.per_source_concurrency`：单资源方并发上限（默认 100）
- `poller.order_workers`：订单处理 worker 数 = 数据库并发事务上限（默认 10，**不建议超过 MySQL 连接池 max_open_conns 的 1/5**）
- `mysql.max_open_conns`：连接池上限（默认 100）
- `http.dns_cache_ttl` / `dns_resolve_timeout`：DNS 缓存与解析超时
