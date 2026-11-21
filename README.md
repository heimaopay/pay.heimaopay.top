# epay.heimaopay（信达支付/易支付系统）部署文档

> 站点：`https://pay.heimaopay.top` ｜ 服务器：`heimao`（43.160.243.209）
> 本仓库 = 服务器部署的完整源码 + 部署说明。数据库结构与初始化 SQL 在 `docs/xindapay_schema.sql`。

## 一、架构总览

```
用户/商户
   │ HTTPS (Cloudflare 代理)
   ▼
heimao nginx (宿主, 80/443)
   │  server_name pay.heimaopay.top
   │  root /opt/xindapay/site/pay.yunzexinda.com
   │  fastcgi_pass 127.0.0.1:9000
   ▼
容器 xindapay-php（自建镜像 xindapay-php:8.2 = php:8.2-fpm + pdo_mysql/mysqli/gd/bcmath/zip）
   │  站点挂载 /opt/xindapay/site → /var/www/html
   │  DB 主机名 = 容器名 xindapay-mysql（docker DNS）
   ▼
容器 xindapay-mysql（mysql:8.0，端口仅 127.0.0.1:3306，数据卷 /opt/xindapay/mysql）
```

- 与 `usdt.heimaopay.top`（BEpusdt 网关，另一容器）同机并存，互不影响。
- 全部 Docker 网络名：`xindapay-net`；两个容器均 `--restart unless-stopped`。

## 二、目录与文件

| 路径 | 说明 |
|---|---|
| `/opt/xindapay/site/pay.yunzexinda.com/` | 站点根（= 本仓库内容，不含 config 密钥） |
| `/opt/xindapay/mysql/` | MySQL 数据目录（唯一数据，务必定期备份） |
| `/opt/xindapay/php-build/Dockerfile` | PHP 镜像构建文件 |
| `/etc/nginx/conf.d/pay.heimaopay.top.conf` | nginx 虚拟主机（80+443） |
| `/etc/letsencrypt/live/pay.heimaopay.top/` | Let's Encrypt 证书（certbot --nginx 签发） |
| `/root/.secrets/xindapay_db.info` | **数据库凭据（root + 应用账号 xindapay），不在仓库** |

**不入仓库的文件**（部署时手工生成，见 `.gitignore`）：
- `config.php`、`telegram/config.php`、`mail_track/config.php` —— 数据库凭据
- 模板取自 `template/xinda`（pay_config.template = 'xinda'，勿改名）

## 三、从零部署步骤

### 3.1 基础环境
```bash
# Docker 已装（OpenCloudOS），nginx 宿主已装；确认 3306/9000 端口空闲
ss -tlnp | grep -E ':3306|:9000'
```

### 3.2 拉取源码
```bash
mkdir -p /opt/xindapay/site
git clone git@github.com:heimaopay/epay.heimaopay.git /root/repos/epay.heimaopay
rsync -a /root/repos/epay.heimaopay/ /opt/xindapay/site/pay.yunzexinda.com/
```

### 3.3 构建 PHP 镜像
```bash
mkdir -p /opt/xindapay/php-build
cat > /opt/xindapay/php-build/Dockerfile <<'EOF'
FROM php:8.2-fpm
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev zip unzip \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install pdo_mysql mysqli gd bcmath zip opcache \
 && rm -rf /var/lib/apt/lists/*
EOF
docker build -t xindapay-php:8.2 /opt/xindapay/php-build
```

### 3.4 启动 MySQL 并导入库
```bash
# 凭据生成并保存（密码示例占位，自行替换）
docker network create xindapay-net
docker run -d --name xindapay-mysql --network xindapay-net --restart unless-stopped \
  -p 127.0.0.1:3306:3306 -v /opt/xindapay/mysql:/var/lib/mysql \
  -e MYSQL_ROOT_PASSWORD=<ROOT密码> -e MYSQL_DATABASE=xindapay \
  -e MYSQL_USER=xindapay -e MYSQL_PASSWORD=<应用密码> mysql:8.0

# 等待完全就绪（初始化期间会重启一次，务必确认连续 3 次探测成功）
for i in $(seq 1 90); do
  docker exec xindapay-mysql mysql -uroot -p<ROOT密码> -h127.0.0.1 -N -e "select 1" >/dev/null 2>&1 && READY=$((READY+1)) || READY=0
  [ $READY -ge 3 ] && break; sleep 2
done

# 导入表结构（业务数据在服务器 /opt/xindapay/mysql，不进仓库）
docker exec -i xindapay-mysql mysql -uroot -p<ROOT密码> --default-character-set=utf8mb4 xindapay \
  < docs/xindapay_schema.sql
```

### 3.5 写配置文件
复制 `config.example.php` 为 `config.php`（telegram/config.php、mail_track/config.php 同理），
填入：host=`xindapay-mysql`、user=`xindapay`、pwd=应用密码、dbname=`xindapay`。

### 3.6 启动 PHP 容器
```bash
docker run -d --name xindapay-php --network xindapay-net --restart unless-stopped \
  -p 127.0.0.1:9000:9000 \
  -v /opt/xindapay/site:/var/www/html \
  xindapay-php:8.2
chown -R 33:33 /opt/xindapay/site/pay.yunzexinda.com
```

### 3.7 nginx 虚拟主机
```nginx
server {
    listen 80;
    server_name pay.heimaopay.top;
    root /opt/xindapay/site/pay.yunzexinda.com;
    index index.php index.html;
    client_max_body_size 50m;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        # 关键：容器内路径 = /var/www/html/pay.yunzexinda.com + URI
        fastcgi_param SCRIPT_FILENAME /var/www/html/pay.yunzexinda.com$fastcgi_script_name;
        include fastcgi_params;
    }
    location ~ /\.(ht|user) { deny all; }
    location ~* ^/(telegram/.*\.(log|txt))$ { deny all; }
}
# 443 server 块同结构，证书 /etc/letsencrypt/live/pay.heimaopay.top/
```
```bash
nginx -t && nginx -s reload
```

### 3.8 DNS 与证书
- Cloudflare：`pay.heimaopay.top` A → 43.160.243.209（Proxied）
- 证书：`certbot certonly --nginx -d pay.heimaopay.top`

## 四、USDT 通道对接（bepusdt 插件）

信达聚合 USDT 收款，走 `plugins/bepusdt/bepusdt_plugin.php`：
- 后台 → 支付通道 → 添加通道：插件 `bepusdt`，类型 `usdt.trc20`（pay_type id=9）
- `appurl`：`https://usdt.heimaopay.top/`（**必须以 / 结尾**）
- `appkey`：BEpusdt 网关的 `api_auth_token`（见 usdt 服务器 `/root/.secrets/` 或 BEpusdt 后台）
- 插件调用 `appurl + api/v1/order/create-transaction`，签名 = md5(参数 ASCII 升序 + token)
- BEpusdt 按 `bep_rate` 表汇率把人民币换算成 USDT 出码

## 五、当前业务配置（品牌/免费模式）

- 后台登录：`/admin/`（账号见服务器 `/root/.secrets/` 与 pay_config 表 admin_user/admin_pwd）
- 品牌：heimaopay（全站已替换，模板目录名仍为 `template/xinda`，勿改）
- 免费模式：reg_pay_price / sys_month_price / sys_extra_device_price / license_price_usdt / settle_fee_min / settle_fee_max / group_buy 均为 0；recharge=1 保留
- 页脚：无版权/备案信息

## 六、升级与回滚

```bash
# 拉最新代码（服务器上的部署目录直接 pull 也行，注意保留 config.php）
cd /opt/xindapay/site/pay.yunzexinda.com && git pull   # 若部署目录本身是仓库
# 或从仓库目录 rsync 覆盖（排除 config*.php）
```
- 数据回滚：`/opt/xindapay/mysql` 目录整体备份后还原即可。

## 七、备份

```bash
# 每日逻辑备份（建议加 cron）
docker exec xindapay-mysql mysqldump -uroot -p<ROOT密码> --single-transaction xindapay \
  | gzip > /opt/backup/xindapay_$(date +%F).sql.gz
```

## 八、故障排查

| 症状 | 原因/处理 |
|---|---|
| 数据库连接失败 getaddrinfo mysql | PHP 配置里 host 必须是容器名 `xindapay-mysql` |
| Access denied for 'root' | config*.php 有 root/root 残留，改为 xindapay 账号 |
| 页面 500 | 看 `docker logs xindapay-php`；`.user.ini` 必须为空或不存在 |
| MySQL 导入时 socket 断连 | 初始化期会重启，等连续 3 次 ping 成功再导入 |
| 文档页 /docs/ 403 | 目录无索引页属正常，直接访问具体 html |
