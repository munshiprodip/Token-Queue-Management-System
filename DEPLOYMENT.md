# KYAMCH TQMS — Production Deployment Guide (Ubuntu + Nginx + MySQL)

## 1. Prerequisites
- Ubuntu Server (22.04 / 24.04 LTS)
- PHP 8.2+ with extensions: `bcmath`, `ctype`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- MySQL 8.0+ (InnoDB) or MariaDB 10.6+
- Nginx + PHP-FPM
- Composer & Node.js / npm (for building frontend assets)

## 2. Install Application & Build Assets
```bash
git clone https://github.com/munshiprodip/Token-Queue-Management-System.git /var/www/tqms
cd /var/www/tqms

composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

## 3. Configure Environment
```bash
cp .env.example .env
php artisan key:generate
```

Update `.env` for production:
```env
APP_NAME="KYAMCH TQMS"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tqms.hospital.local

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tqms_prod
DB_USERNAME=tqms_user
DB_PASSWORD=<strong-unique-password>
```

Set directory permissions so PHP-FPM (`www-data`) can write only to `storage/` and `bootstrap/cache/`:
```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

## 4. Database Migration & Production Seeding
Run migrations and idempotent settings initialization:
```bash
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
```
> **Note:** `php artisan db:seed --force` initializes `organization_settings` and `token_print_settings` safely without inserting demo users, sample tokens, or test data, and is safe to re-run. Never run `LocalDemoSeeder` in production.

## 5. Create the First Administrator Account
Run the interactive command to provision the first active `ADMIN` account:
```bash
php artisan tqms:create-admin
```
Or pass options explicitly:
```bash
php artisan tqms:create-admin --username=admin --name="System Administrator" --password="<StrongPassword>"
```
Passwords are hashed automatically and existing usernames are never overwritten.

## 6. Optimize & Configure Nginx
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Configure Nginx with document root `/var/www/tqms/public`, PHP-FPM, and **hospital LAN IP restrictions** on `/kiosk` and `/display` (for example, `allow 192.168.0.0/16; allow 10.0.0.0/8; deny all;`).

Ensure the public storage symlink exists so Nginx serves uploaded logos and advertisement videos directly as static files with byte-range seeking support:
```bash
php artisan storage:link
```

For large video uploads (up to 100 MB), configure PHP and Nginx:
- **Nginx (`/etc/nginx/sites-available/tqms`):** `client_max_body_size 110M;`
- **PHP-FPM (`php.ini`):** `upload_max_filesize = 100M` and `post_max_size = 110M`
- **Storage permissions & backup:** ensure `storage/app/public/display-media` is writable by `www-data` and included in regular backups alongside the MySQL database.

## 7. Next Steps
1. Sign in as the administrator at `/login`.
2. Configure **Settings → Organization Settings**, **Settings → Token Print Settings**, and **Settings → Voice Announcement**.
3. Create Service Categories, Services, Token Issuers (kiosks with cutoff time & working hours), Service Counters, and Staff Users (`Administrator` or `Counter Operator`).
4. Configure Windows kiosk PCs following [KIOSK-SETUP.md](KIOSK-SETUP.md).

## 8. Upgrading Existing Deployments
When pulling updates onto an existing production server:
```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
The migration `2026_01_01_000010_deactivate_obsolete_issuer_users` automatically deactivates any legacy `ISSUER` user accounts and clears their active sessions while preserving all user rows, tokens, and audit events. Administrators can explicitly reassign those deactivated accounts to `Administrator` or `Counter Operator` from **Users** if needed.
