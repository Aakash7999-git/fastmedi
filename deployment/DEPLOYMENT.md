# FastMedi Production Deployment, Staging & Rollback Runbook

## 1. Web Server Root (CRITICAL)
- **Apache**: Configure VirtualHost using `deployment/apache-vhost.conf` so `DocumentRoot` points EXCLUSIVELY to `<project>/public`. Never expose `<project>/` itself.
- **Nginx**: Configure `deployment/nginx.conf` so `root` points EXCLUSIVELY to `/var/www/fastmedi/public`.
- **Fallback Protection**: Root `.htaccess` and hardened `public/.htaccess` disable `Indexes`, deny dotfiles (`.env`, `.git`), internal directories (`app/`, `config/`, `database/`, `storage/`, `vendor/`), and script execution inside `public/storage`.

> **Note on local folder name**: The active repository path is `C:\xampp\htdocs\fastmedi` (without a trailing `a`). If using `http://localhost/fastmedia/`, update the folder/VirtualHost alias accordingly.

## 2. Environment & Permissions
```bash
cp deployment/.env.production.example .env
php artisan key:generate --force
chmod 600 .env
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

## 3. Build & Production Caching
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan storage:link
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

## 4. Queue Worker (Supervisor)
```ini
[program:fastmedi-worker]
command=php /var/www/fastmedi/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/fastmedi/storage/logs/worker.log
```

## 5. Scheduler (Cron)
```cron
* * * * * cd /var/www/fastmedi && php artisan schedule:run >> /dev/null 2>&1
```
Scheduled tasks registered in `routes/console.php`:
- `subscriptions:check-expiries` (hourly)
- `subscriptions:send-renewal-reminders` (daily at 09:00)
- `fastmedi:run-finance-automation` (daily at 08:00)

## 6. Backups (Mandatory Before Every Release)
```bash
# Database backup (MySQL 8)
mysqldump -u fastmedi_app -p --single-transaction --routines fastmedi_prod | gzip > backups/db-$(date +%F-%H%M).sql.gz

# Private storage backup (prescriptions, business licenses, expense receipts)
tar -czf backups/storage-private-$(date +%F-%H%M).tar.gz storage/app/private
```

## 7. Staging Smoke Test Checklist
- [ ] `GET /.env`, `GET /composer.json`, `GET /vendor/`, `GET /artisan` return **403/404** (never 200 or directory listing).
- [ ] HTTPS redirect works and `Strict-Transport-Security` header is present.
- [ ] `APP_DEBUG=false`; visiting a non-existent route shows branded `404` page with zero stack trace.
- [ ] Login, MFA, logout, and password reset work over HTTPS with `HttpOnly`, `Secure`, `SameSite=Lax` cookies.
- [ ] Pharmacy POS, Clinic OPD, Hospital IPD, Pathology Lab report release, Patient Portal, and Finance statements all pass end-to-end smoke checks.
- [ ] Uploaded private files (`tenants/...`) cannot be opened directly via URL without authentication & authorization.

## 8. Rollback Procedure
```bash
php artisan down --retry=60
git checkout <previous-stable-tag>
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan config:cache && php artisan route:cache && php artisan view:cache
# Only if database rollback is required (restore verified backup):
# gunzip -c backups/db-YYYY-MM-DD-HHMM.sql.gz | mysql -u fastmedi_app -p fastmedi_prod
php artisan up
```
