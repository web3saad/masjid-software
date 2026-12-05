# 08 — Deployment on Hostinger KVM 2

Server: 2 vCPU · 8 GB RAM · 100 GB NVMe · 8 TB bandwidth.

## 1. Expected load

About 25 staff users, with perhaps 5–10 at the same time; teachers peak at attendance time. The database stays under 1 GB for years. Uploaded files live in R2, not on the VPS. **This server has large headroom.** The only heavy operation is batch PDF generation, which runs on the queue with one worker so it can never starve web requests.

## 2. Server layout

| Item | Choice |
|---|---|
| OS | Ubuntu 24.04 LTS (or 26.04 LTS if Hostinger's template offers it), minimal install, no control panel |
| Web | Nginx → PHP-FPM 8.4 over a Unix socket |
| PHP extensions | `bcmath, ctype, curl, dom, fileinfo, gd (with WebP), intl, mbstring, mysql, opcache, xml, zip` |
| Database | MySQL 8.4 LTS on the same server, bound to `127.0.0.1` |
| Background | Supervisor runs **one** `queue:work` process; cron runs `schedule:run` every minute |
| TLS / edge | DNS on Cloudflare, proxied (orange cloud): DDoS protection, hidden origin IP. SSL mode **Full (strict)** with a Cloudflare Origin Certificate on Nginx (or Let's Encrypt) |
| Files | Cloudflare R2: bucket `…-files` (private) and bucket `…-backups` (private, separate API token) |
| Mail (alerts, password links) | Transactional SMTP provider (← to choose, doc 10) |

```
/var/www/masjid/
├── releases/2026xxxxxxxxxx/   one folder per deploy (last 5 kept)
├── shared/.env                mode 640
├── shared/storage/            logs, framework cache
└── current → releases/…      symlink switched atomically
```

## 3. Configuration

**PHP-FPM pool** (`/etc/php/8.4/fpm/pool.d/masjid.conf`)
```ini
pm = dynamic
pm.max_children = 16        ; ~60–80 MB each → ≈1.2 GB worst case
pm.start_servers = 4
pm.min_spare_servers = 2
pm.max_spare_servers = 6
pm.max_requests = 500
php_admin_value[memory_limit] = 256M
php_admin_value[upload_max_filesize] = 20M
php_admin_value[post_max_size] = 25M
php_admin_value[expose_php] = Off
```
OPcache: `opcache.memory_consumption=192`, `opcache.max_accelerated_files=20000`, `opcache.validate_timestamps=0` (each deploy reloads PHP-FPM). JIT is not needed. The queue worker CLI uses `memory_limit=512M` for large PDFs.

**MySQL** (`/etc/mysql/mysql.conf.d/zz-masjid.cnf`)
```ini
bind-address               = 127.0.0.1
character-set-server       = utf8mb4
collation-server           = utf8mb4_unicode_ci
innodb_buffer_pool_size    = 2G        # the whole dataset fits in memory with room to grow
innodb_redo_log_capacity   = 512M
max_connections            = 60        # 16 FPM + worker + scheduler + admin, with margin
slow_query_log             = 1
long_query_time            = 1
binlog_expire_logs_seconds = 604800    # 7 days of binlogs → point-in-time recovery
```
Memory budget: MySQL ≈2.5 GB, PHP-FPM ≤1.2 GB, worker ≤0.5 GB, OS and page cache take the rest. About 3 GB is free for spikes.

**Nginx** (main points)
- `root /var/www/masjid/current/public;` `try_files $uri $uri/ /index.php?$query_string;` and only `index.php` goes to PHP-FPM.
- `client_max_body_size 25M;`, gzip on, `/build/*` assets get `expires 1y` and `immutable`. Dotfiles are denied.
- Security headers from doc 07.
- **Real client IP behind Cloudflare:** `set_real_ip_from` for Cloudflare's published ranges plus `real_ip_header CF-Connecting-IP;`. Without this, rate limits and audit logs would only see Cloudflare's IPs.
- Optional hardening: allow ports 80/443 only from Cloudflare ranges at the firewall.

**Supervisor**
```ini
[program:masjid-worker]
command=php /var/www/masjid/current/artisan queue:work database --queue=default,documents --sleep=3 --tries=3 --max-time=3600
user=www-data
numprocs=1
autorestart=true
stopwaitsecs=120
```
**Cron** (`www-data`): `* * * * * cd /var/www/masjid/current && php artisan schedule:run >> /dev/null 2>&1`

**Laravel `.env` (production)**: `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=Asia/Kolkata`, `SESSION_DRIVER=database`, `SESSION_TABLE=user_sessions`, `SESSION_SECURE_COOKIE=true`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=r2`, `LOG_STACK=daily` (14 days).

## 4. Deployment procedure

Recommended: a **private GitHub repository** with GitHub Actions, which runs tests, builds CSS/JS with Vite and then deploys over SSH. Node therefore never runs on the server.

```bash
# deploy.sh (run by CI over SSH, or by hand)
set -euo pipefail
R=/var/www/masjid/releases/$(date +%Y%m%d%H%M%S)
git clone --depth 1 --branch main "$REPO" "$R"
ln -s /var/www/masjid/shared/.env "$R/.env"
rm -rf "$R/storage" && ln -s /var/www/masjid/shared/storage "$R/storage"
cd "$R"
composer install --no-dev --optimize-autoloader --no-interaction
# public/build/ is uploaded from the CI artifact
php artisan backup:run --only-db --disable-notifications   # safety copy before migrating
php artisan migrate --force
php artisan optimize                                     # config, routes, views, events cached
ln -sfn "$R" /var/www/masjid/current
sudo systemctl reload php8.4-fpm
php artisan queue:restart
ls -1dt /var/www/masjid/releases/* | tail -n +6 | xargs rm -rf
```
Migrations are written to stay compatible with the previous release while the symlink switches. Rollback means pointing `current` back to the previous release (and restoring the pre-deploy dump if a migration changed data).

## 5. Backups and recovery

| Layer | What | Frequency | Retention | Where |
|---|---|---|---|---|
| Database dump | `spatie/laravel-backup`, encrypted zip (archive password in `.env`) | Daily 02:00 + before every deploy | 7 daily, 4 weekly, 12 monthly | R2 backup bucket |
| Binary logs | Point-in-time recovery after a bad change | Continuous | 7 days | VPS disk |
| Uploaded files | R2 is durable; the app never hard-deletes (30-day purge window) | — | — | R2 |
| Whole server | Hostinger VPS snapshot (extra layer, not the primary backup) | Weekly | Hostinger's limit | Hostinger |
| Config | Nginx/PHP/MySQL/Supervisor files in the repo under `deploy/` | On change | git | GitHub |

- **Monitoring:** `backup:monitor` emails admins if the newest backup is older than 26 hours or the backup bucket grows abnormally.
- **Restore drill (monthly):** download the latest dump, restore it into a scratch database, run `php artisan app:verify-integrity` (ledger sums, sequence gaps, orphan checks) and record the result.
- **Targets:** if the server is lost, RPO ≤ 24 h and RTO ≈ 2 h (new VPS from the runbook plus the latest dump). If a mistake is made on a live server, RPO is minutes (binlogs). If 24 h is too long for accounting, add hourly binlog upload to R2 (← to confirm).

## 6. Monitoring and maintenance

- Uptime: external monitor on `/up` (for example UptimeRobot free tier), alerting by email or phone.
- Logs: daily rotation for 14 days; `failed_jobs` checked by the scheduler, which emails admins.
- Disk: alert at 80% (simple cron + mail).
- MySQL slow-query log reviewed monthly.
- Updates: unattended security upgrades for the OS; `composer update` monthly in a branch → tests → deploy.

## 7. Scaling later (no redesign needed)

The app server stores nothing that matters locally: files are in R2, and sessions, cache and queue are in the database. To grow:
1. Move sessions, cache and queue to Redis (a config change).
2. Move MySQL to its own server or a managed database.
3. Add app servers behind a load balancer (Cloudflare Load Balancing or Nginx), with one dedicated worker server for PDFs.
