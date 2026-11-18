# 打包部署指南（sms-api Go 版）

## 一、本地打包（Windows 开发机 → Linux 服务器）

```bash
cd D:\wwwroot\5s\Fangyuan\swoole_server\golang

# 1. 拉取依赖（只需第一次）
go mod download

# 2. 交叉编译 Linux 可执行文件（CGO 禁用，纯静态，不依赖 glibc）
set GOOS=linux
set GOARCH=amd64
set CGO_ENABLED=0
go build -ldflags "-s -w" -o sms-api ./cmd/server

# Git Bash 下等价写法：
GOOS=linux GOARCH=amd64 CGO_ENABLED=0 go build -ldflags "-s -w" -o sms-api ./cmd/server

# 3. 打包（二进制 + 配置 + 说明）
tar -czf sms-api-linux-amd64.tar.gz sms-api configs/config.yaml README.md

# 如需 arm64 架构服务器（如部分云主机）：
GOOS=linux GOARCH=arm64 CGO_ENABLED=0 go build -ldflags "-s -w" -o sms-api ./cmd/server
```

> `-ldflags "-s -w"` 去掉符号表和调试信息，体积减小约 30%。
> 二进制完全静态，扔到任何 Linux 发行版都能直接跑，无需安装 Go 环境。

## 二、上传到服务器

```bash
# Windows（PowerShell / Git Bash 均可）
scp sms-api-linux-amd64.tar.gz root@你的服务器IP:/opt/sms-api/

# 或 Windows 10+ 自带 scp
scp sms-api-linux-amd64.tar.gz root@你的服务器IP:/opt/sms-api/
```

## 三、服务器上部署

```bash
ssh root@你的服务器IP

# 1. 解压
mkdir -p /opt/sms-api && cd /opt/sms-api
tar -xzf sms-api-linux-amd64.tar.gz
chmod +x sms-api

# 2. 修改配置（Redis/MySQL 地址密码改为线上值）
vim configs/config.yaml

# 3. 首次前台试运行，确认能连上 Redis/MySQL 且端口监听正常
./sms-api -conf configs/config.yaml
# 看到 "sms-api started, ports: [8818 8858 8868]" 即正常，Ctrl+C 退出
```

## 四、配置 systemd 守护（推荐，开机自启 + 崩溃自动拉起）

```bash
cat > /etc/systemd/system/sms-api.service <<'EOF'
[Unit]
Description=sms-api Go server
After=network.target mysqld.service redis.service

[Service]
Type=simple
WorkingDirectory=/opt/sms-api
ExecStart=/opt/sms-api/sms-api -conf /opt/sms-api/configs/config.yaml
Restart=always
RestartSec=3
LimitNOFILE=1024000
LimitNPROC=65535

[Install]
WantedBy=multi-user.target
EOF

systemctl daemon-reload
systemctl enable sms-api
systemctl start sms-api

# 常用运维命令
systemctl status sms-api          # 查看状态
systemctl restart sms-api         # 重启
journalctl -u sms-api -f          # 实时日志
```

> `LimitNOFILE=1024000` 必须设置：10万 QPS 需要大量连接，系统默认 1024 会直接导致服务不可用。

## 五、验证

```bash
# 健康检查（任一端口）
curl http://127.0.0.1:8818/stats_check

# 业务接口冒烟（换成真实用户参数）
curl -X POST http://127.0.0.1:8818/api/open_api/userInfo \
  -d "clientId=你的UID&apiKey=你的TOKEN"
```

## 六、从 PHP 版切换流量

1. Go 版部署完成后，先用一个端口（如 8868）接入部分客户验证；
2. 观察 `/stats_check`、日志目录 `./log/` 无异常后；
3. 负载均衡/客户配置把 8818、8858 切到 Go 服务（PHP 的 httpServer 用 `php httpServer.php stop` 停止）；
4. 回滚方案：Go 版直接 `systemctl stop`，PHP 版 `php httpServer.php start` 即可恢复。

## 七、上线前服务器调优清单（重要）

```bash
# 1. 系统文件句柄与端口范围（/etc/sysctl.conf）
cat >> /etc/sysctl.conf <<'EOF'
fs.file-max = 1024000
net.ipv4.ip_local_port_range = 1024 65535
net.ipv4.tcp_max_syn_backlog = 65535
net.core.somaxconn = 65535
net.netfilter.nf_conntrack_max = 1048576
EOF
sysctl -p

# 2. MySQL（写密集必调，否则高并发下写入被 fsync 拖垮）
mysql -uroot -p -e "
SET GLOBAL innodb_flush_log_at_trx_commit = 2;
SET GLOBAL sync_binlog = 0;
SET GLOBAL max_connections = 2000;"
# 并写入 my.cnf 持久化：
# innodb_flush_log_at_trx_commit = 2
# sync_binlog = 0
# max_connections = 2000
# wait_timeout = 600

# 3. Redis（10万 QPS 短命令，单实例足够；务必确认空闲内存充足）
redis-cli CONFIG SET maxmemory-policy noeviction   # 业务 key 不能被驱逐

# 4. DNS 加固（防解析超时，双保险）
yum install -y dnsmasq && systemctl enable --now dnsmasq
echo "nameserver 127.0.0.1" > /etc/resolv.conf    # 或在 Go 配置里把资源方域名写 /etc/hosts
```

## 八、多进程水平扩展（需要时）

单机不够时，同一台机器起 2~4 个实例，把 `config.yaml` 中 `reuse_port: true` 打开，
所有实例共享同一端口，内核自动负载均衡；上游多机则在 LB（Nginx/云负载均衡）上挂多个节点即可。
统计计数会按实例批量刷 Redis，天然聚合，无需额外处理。
