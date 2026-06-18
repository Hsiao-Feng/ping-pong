# Ping Pong

*[中文说明](README.zh-CN.md)*

<img alt="Screenshot" src="https://github.com/user-attachments/assets/69b89811-6c46-4693-a09e-f48e814c078b" />

A liveness monitor. Devices POST a heartbeat on a fixed schedule, and the system
shows whether each device is online.

Written in PHP, built with the help of Claude.

## Features

- Multiple monitored devices, each with its own ping token and configurable
  interval + grace period.
- Optional password access. When on, the status page requires login and the API
  requires a per-user key.
- Station master account plus addable viewer accounts. Every login is recorded
  (who, IP, User-Agent, when) for the admin to review.
- JSON API for the latest status of all devices.
- Per-device heartbeat retention (keep last N) to bound database growth.
- SQLite (random, unguessable filename) or MySQL / MariaDB, chosen during install.

## Install

1. Upload the whole directory to your server. It doesn't have to be the web root;
   a subdirectory works too.
2. Make sure PHP can write to `data/` (SQLite) and `config/`:
   ```
   chmod 755 data config
   ```
3. Visit `install.php` in a browser. Pick a database, create the admin account,
   and decide whether to require login.
4. **Delete `install.php`** afterwards. That said, the installer also refuses to
   re-run while `config/config.php` exists.

### Resetting the install

Delete `config/config.php` (for SQLite, also delete the `data/*.sqlite` file),
then re-run `install.php`.

## Phone setup

In Admin, add a device and copy its ping token. Have the phone POST on a schedule
(e.g. Tasker, iOS Shortcuts automation, or a cron-like app):

```
curl -d "token=TOKEN&message=ok&battery=80" https://EXAMPLE.DOMAIN/ping.php
```

Any extra POST fields beyond `token` (battery, lat, lng, message, ...) are stored
as the payload.

A device is shown **OFFLINE** when `now - last_ping > interval + grace`.

## API

```
GET /api.php
```

Returns the latest status of every device. When password access is on, send a
user's API key (from Admin → Your API key):

```
curl -H "X-API-Key: YOUR_KEY" https://your-host/api.php
# or
curl "https://your-host/api.php?key=YOUR_KEY"
```

Response:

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

## Security

Some files should be blocked from web access at the server level to avoid leaking
information. Apache is covered by the bundled `.htaccess` files. For Nginx, add
the following to your `server` block so the database and internal files can't be
downloaded:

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

The SQLite file is created with a random name (`data/ping_<random>.sqlite`), so
even without these rules it isn't trivially guessable — but add them anyway.

## How offline detection works

Offline status is computed on demand when the page is opened or the API is called
(no cron needed). This means a device only flips to OFFLINE when someone looks.
