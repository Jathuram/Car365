# Deployment Guide — CeylonDrive Car Rental Management System

## 1. Server Requirements
- PHP 8.2+ (8.3 recommended) with `bcmath`, `ctype`, `curl`, `dom`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `sodium`, `xml`, `zip`
- MySQL 8.0+ or MariaDB 10.6+
- Nginx or Apache pointing document root to `/public`
- Composer 2.x & Node.js 20+ (for building assets)
- HTTPS certificate (mandatory in production)

## 2. Environment Setup
1. Clone/upload source code to the server.
2. Copy `.env.example` to `.env` and configure production values:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://yourdomain.com`
   - `DB_*` credentials (never use empty root password in production)
   - `MAIL_*` SMTP credentials (for external email notifications)
   - `SESSION_SECURE_COOKIE=true`
3. Install dependencies and build:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --class=RolesAndPermissionsSeeder --force
   php artisan db:seed --class=SettingsAndCatalogSeeder --force
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
   > Notice: `DemoDataSeeder` is skipped automatically when `APP_ENV=production` (unless `SEED_DEMO=true`).

## 3. Permissions & Private Storage
Ensure `storage/` and `bootstrap/cache/` are writable by the web server user (`www-data`).
Sensitive customer IDs, vehicle compliance docs, expense receipts, and SQL backups live under `storage/app/private` (`local` disk, `serve => false`) and are **never** exposed under `public/`.

## 4. Scheduler & Queue Cron
Add this cron entry to run scheduled reminders hourly:
```cron
* * * * * cd /path/to/Car-System && php artisan schedule:run >> /dev/null 2>&1
```

## 5. Database Backup & Restore
- **Create**: Use **Admin → Backups → Create Secure Backup Now** (generates timestamped `.sql` dump inside `storage/app/private/backups/`).
- **Restore**: Download the `.sql` dump securely and execute:
  ```bash
  mysql -u <user> -p <database_name> < backup_mysql_YYYYMMDD_HHMMSS.sql
  ```
