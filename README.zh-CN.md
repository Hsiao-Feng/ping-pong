# Ping Pong

*[English](README.md)*

<img alt="截图" src="https://github.com/user-attachments/assets/69b89811-6c46-4693-a09e-f48e814c078b" />

一个存活监控系统。设备按固定周期 POST 一条心跳，系统展示每台设备的在线状态。

程序使用 PHP，由 Claude 辅助制作。

## 功能

- 支持多台被监控设备，每台有自己的 ping token，可单独配置心跳间隔和宽限期。
- 可选的密码访问。开启后，状态页需要登录，API 需要每个用户专属的 key。
- 站长账户外加可添加的查看者账户。每次登录都会被记录（谁、IP、User-Agent、时间），供站长查看。
- 提供 JSON API，获取所有设备的最新状态。
- 每台设备可设心跳保留条数（只保留最近 N 条），控制数据库体积增长。
- 安装时可选 SQLite（随机、不可猜测的文件名）或 MySQL / MariaDB。

## 安装

1. 把整个目录上传到服务器，可以不必放在网站根目录，子目录也是可以的。
2. 确保 PHP 对 `data/`（SQLite）和 `config/` 有写权限：
   ```
   chmod 755 data config
   ```
3. 浏览器访问 `install.php`。选择数据库、创建管理员账户、决定是否要求登录。
4. 装完后请**删除 `install.php`**。不过，只要 `config/config.php` 还在，安装程序也会拒绝重复运行。

### 重置安装

删除 `config/config.php`（SQLite 还需删 `data/*.sqlite` 文件），然后重新运行 `install.php`。

## 手机配置

在后台添加一台设备并复制它的 ping token。让手机按周期 POST（比如用 Tasker、iOS 快捷指令自动化，或类似 cron 的 App）：

```
curl -d "token=TOKEN&message=ok&battery=80" https://EXAMPLE.DOMAIN/ping.php
```

除 token 外的任何额外 POST 字段（battery、lat、lng、message……）都会作为 payload 存下来。

当 `当前时间 - 最后一次心跳 > 间隔 + 宽限` 时，设备会显示为 **OFFLINE**。

## API

```
GET /api.php
```

返回每台设备的最新状态。开启密码访问后，需带上某个用户的 API key（在 后台 → 你的 API key 处获取）：

```
curl -H "X-API-Key: 你的KEY" https://你的域名/api.php
# 或
curl "https://你的域名/api.php?key=你的KEY"
```

返回示例：

```json
{
  "ok": true,
  "now": 1750000000,
  "devices": [
    {"name": "Phone", "slug": "phone-ab12cd", "status": "online",
     "last_seen": 1749999000, "last_seen_iso": "2026-06-18T12:30:00+00:00",
     "interval_seconds": 3600, "grace_seconds": 900}
  ]
}
```

## 安全设置

一些文件最好由服务器配置禁止 Web 访问以防止泄露信息。Apache 已由自带的 `.htaccess` 文件覆盖。如果用 Nginx，请在你的 `server` 块里加上下面的规则，避免数据库和内部文件被下载：

```nginx
location ~* \.(sqlite|db)$            { deny all; return 403; }
location ^~ /data/                    { deny all; return 403; }
location ^~ /config/                  { deny all; return 403; }
location ^~ /lib/                      { deny all; return 403; }

location ~ \.php$ {
    include        fastcgi_params;
    fastcgi_pass   unix:/run/php/php7.2-fpm.sock;
    fastcgi_param  SCRIPT_FILENAME $document_root$fastcgi_script_name;
}
```

SQLite 文件使用随机文件名创建（`data/ping_<随机串>.sqlite`），所以即使没有这些
规则也不容易被猜到——但仍然建议加上。



## 离线检测的工作方式

离线状态是在打开页面 / 调用 API 时即时计算的（无需 cron）。也就是说，只有当有人来查看时，设备才会被翻成 OFFLINE。

