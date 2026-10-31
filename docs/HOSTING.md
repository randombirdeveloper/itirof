# Non-Docker Hosting Deployment Guide (`deploy/hosting`)

This guide covers deploying the framework to classic shared hosting (cPanel, Plesk, DirectAdmin with Apache or LiteSpeed) and non-Docker VPS environments (Nginx + PHP-FPM Unix socket + MariaDB). Docker remains the primary environment (`docs/DOCKER.md`); `deploy/hosting/` is the supported secondary deployment target using the exact same codebase.

---

## 1. System Requirements

1. **PHP Version:** PHP `>= 8.4` (`8.4`, `8.5`, `8.6+` supported).
2. **Required PHP Extensions:**
   - `pdo` and `pdo_mysql`
   - `intl`
   - `mbstring`
   - `zip`
   - `opcache`
   - `redis` *(optional — only needed when `CACHE_DRIVER=redis`; shared hosting without Redis uses `CACHE_DRIVER=file`)*
3. **Database:** MariaDB `11.4+` (or MySQL `8.0+`) with `InnoDB` and `utf8mb4_unicode_ci`.
4. **HTTPS:** Required in production (`session.cookie_secure = 1` is enforced).

---

## 2. Building the Deployment Package

Run the packaging script locally or download the `hosting-release` artifact from GitHub Actions CI:

```sh
sh deploy/hosting/build.sh
```

This creates `storage/cache/hosting-release.zip` containing:
- Production Composer dependencies (`composer install --no-dev --optimize-autoloader`).
- Published static assets in `public/assets/dist/` (`php bin/console assets:publish`).
- Apache/LiteSpeed rules in `public/.htaccess` and PHP runtime settings in `public/.user.ini`.
- Empty writable `storage/{cache,logs,uploads}` directories.
- **Excluded from archive:** `agent.md`, `MEMORY.md`, `tests/`, `docker/`, `.github/`, `secrets/`, `.env`, `.git/`.

---

## 3. Directory Structure on the Server

Only the `public/` directory may be exposed to the web. All application code, `.env`, and `storage/` must live **outside** the web document root.

### Option A: Document Root Can Be Changed to `public/` (VPS, Plesk, cPanel Addon/Subdomain, Cloud Panels)

Extract `hosting-release.zip` into your application directory (for example `/home/username/app` or `/var/www/html`) and point the domain's Document Root to `public/`:

```text
/home/username/app/
├─ .env                  (chmod 600, outside docroot)
├─ app/
├─ bin/
├─ config/
├─ database/
├─ extensions/
├─ resources/
├─ storage/              (chmod 750, writable by PHP user)
├─ themes/
├─ vendor/
└─ public/               <-- Web Document Root points here
   ├─ index.php
   ├─ .htaccess
   ├─ .user.ini
   └─ assets/dist/
```

### Option B: Shared Hosting Where `public_html/` Cannot Be Changed

If your hosting panel forces the primary domain document root to `/home/username/public_html`:

1. Extract the archive into `/home/username/app-root/` (one level **above** `public_html/`).
2. Move the contents of `/home/username/app-root/public/` (`index.php`, `.htaccess`, `.user.ini`, `assets/`) into `/home/username/public_html/`.
3. Set `APP_BASE_PATH` in `/home/username/public_html/.htaccess`:

```apache
SetEnv APP_BASE_PATH /home/username/app-root
```

`public/index.php` and `App\Config\FileConfig` automatically resolve `/home/username/app-root` via `APP_BASE_PATH` so `.env`, `vendor/`, `app/`, and `storage/` remain safely outside `public_html/`.

---

## 4. `.env` Configuration

Copy `.env.example` to `.env` in the application root (`APP_BASE_PATH/.env`) and restrict its permissions to `600`:

```sh
cp .env.example .env
chmod 600 .env
```

Generate a cryptographically random 64-hex-character `APP_KEY` (`php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`) and configure `.env`:

```ini
APP_ENV=production
APP_URL=https://example.com
APP_KEY=replace_with_64_char_random_hex_secret_at_least_32_bytes_long
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_SUPPORTED_LOCALES=en,tr
APP_TIMEZONE=UTC
CACHE_DRIVER=file
DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=cpanel_dbname
DB_USER=cpanel_dbuser
DB_PASSWORD="replace_with_strong_database_password"
SECURITY_ALLOWED_HOSTS=example.com,www.example.com
SECURITY_TRUSTED_PROXIES=
```

- **Cache Driver:** Set `CACHE_DRIVER=file` on shared hosting without Redis (uses `flock`-backed atomic storage in `storage/cache/store/`). If Redis is available, set `CACHE_DRIVER=redis` along with `REDIS_HOST`, `REDIS_PORT`, and `REDIS_PASSWORD`.
- **Reverse Proxy / Cloudflare:** If the site runs behind Cloudflare or a load balancer, set `SECURITY_TRUSTED_PROXIES` to the proxy IP list so `RateLimiter` and `SecurityHeadersMiddleware` trust `X-Forwarded-For` and `X-Forwarded-Proto`.

---

## 5. Database & Platform Setup (Web Wizard, SSH, or phpMyAdmin)

### 5.1 Step-by-Step Web Installation Wizard (`/tr/kurulum` or `/en/install`)

Open `https://example.com/tr/kurulum` (or `https://example.com/en/install`) in your browser to run the 5-step Default-Theme Installation Wizard:
1. **Environment & Hosting Diagnostics:** Verifies PHP extensions, writable `storage/` directories, `CACHE_DRIVER=file` / `redis`, and optionally persists `.env`.
2. **Default Theme & Appearance Customizer:** Configures default surface mode, accent palette, font style, navigation layout, and column structure with live preview (`ThemeToggle.js`).
3. **Administrator Account:** Creates the primary Argon2id Super Administrator account with full RBAC permissions.
4. **Active Extensions Selection:** Installs and attaches selected plugins in topological dependency order.
5. **Entity Schema & Seeding:** Synchronizes all `BaseEntity` tables via `EntitySchemaSynchronizer` and runs `SeederRunner`, then writes `storage/cache/installed.json` to lock unauthenticated re-runs (`PermissionKey::EXTENSION_MANAGE` required afterwards).

### 5.2 With SSH Access (VPS or SSH-enabled Hosting)

Run migrations (and optional seeders) from the application root:

```sh
php bin/console migrate
php bin/console db:seed
```

### 5.3 Without SSH Access (phpMyAdmin SQL Import)

If your shared host does not provide SSH access:
1. Either run `php bin/console migrate` locally against a local MariaDB database and export a `.sql` dump via `mysqldump` / phpMyAdmin, **or**
2. Open **phpMyAdmin** in your hosting control panel, select your database, open the **SQL** tab, and execute the core schema below:

```sql
CREATE TABLE IF NOT EXISTS `migrations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `migration` VARCHAR(255) NOT NULL UNIQUE,
    `executed_at` VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(190) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `status` VARCHAR(32) NOT NULL,
    `locale` VARCHAR(10) NOT NULL,
    `email_verified_at` VARCHAR(40) NULL,
    `version` INT NOT NULL DEFAULT 1,
    `created_at` VARCHAR(40) NOT NULL,
    `updated_at` VARCHAR(40) NOT NULL,
    `deleted_at` VARCHAR(40) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `name_key` VARCHAR(150) NOT NULL,
    `version` INT NOT NULL DEFAULT 1,
    `created_at` VARCHAR(40) NOT NULL,
    `updated_at` VARCHAR(40) NOT NULL,
    `deleted_at` VARCHAR(40) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `key_name` VARCHAR(150) NOT NULL UNIQUE,
    `extension` VARCHAR(100) NULL,
    `version` INT NOT NULL DEFAULT 1,
    `created_at` VARCHAR(40) NOT NULL,
    `updated_at` VARCHAR(40) NOT NULL,
    `deleted_at` VARCHAR(40) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `role_id` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT NOT NULL,
    `permission_id` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `token_hash` VARCHAR(255) NOT NULL,
    `expires_at` VARCHAR(40) NOT NULL,
    `used_at` VARCHAR(40) NULL,
    `version` INT NOT NULL DEFAULT 1,
    `created_at` VARCHAR(40) NOT NULL,
    `updated_at` VARCHAR(40) NOT NULL,
    `deleted_at` VARCHAR(40) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `event` VARCHAR(120) NOT NULL,
    `context_json` TEXT NOT NULL,
    `ip_address` VARCHAR(64) NULL,
    `version` INT NOT NULL DEFAULT 1,
    `created_at` VARCHAR(40) NOT NULL,
    `updated_at` VARCHAR(40) NOT NULL,
    `deleted_at` VARCHAR(40) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `extensions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `extension_version` VARCHAR(40) NOT NULL,
    `status` VARCHAR(40) NOT NULL,
    `version` INT NOT NULL DEFAULT 1,
    `created_at` VARCHAR(40) NOT NULL,
    `updated_at` VARCHAR(40) NOT NULL,
    `deleted_at` VARCHAR(40) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `migrations` (`migration`, `executed_at`)
VALUES ('2026_10_24_000001_create_core_tables.php', UTC_TIMESTAMP());
```

---

## 6. Permissions, Web Server, and PHP Hardening

1. **Storage Permissions:** Ensure `storage/`, `storage/cache/`, `storage/logs/`, and `storage/uploads/` are writable by the PHP user (`chmod -R 750 storage`).
2. **Apache / LiteSpeed (`public/.htaccess`):** Included automatically. Disables directory listing, blocks dotfiles (`/.`), returns `404` for direct `.php` requests other than `/index.php`, rewrites all routes to `index.php`, enables `DEFLATE` compression, and sets 30-day immutable cache headers on static assets.
3. **PHP User Settings (`public/.user.ini`):** Included automatically. Enforces `display_errors = Off`, `log_errors = On`, strict cookie/session settings (`cookie_httponly = 1`, `cookie_secure = 1`, `cookie_samesite = Lax`, `sid_length = 48`), `zend.assertions = -1`, upload limits (`8M`/`10M`), and OPcache.
4. **System-Level PHP Settings:** In your hosting panel (or VPS `php.ini`), request or configure `expose_php = Off`, `allow_url_fopen = Off`, `allow_url_include = Off`, `open_basedir`, and `disable_functions = exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec,dl,show_source`.
5. **VPS with Nginx:** Copy `deploy/hosting/nginx.vps.conf` to `/etc/nginx/sites-available/app.conf` and adjust `fastcgi_pass unix:/run/php/php-fpm.sock;` and `root /var/www/html/public;` to match your server paths.
6. **Wildcard Subdomains (`extensions/franchise` — `vendor/franchise`):** Configure a wildcard DNS `A`/`AAAA` record (`*.itirof.com`), issue a wildcard TLS certificate (`certbot -d itirof.com -d "*.itirof.com"`), point the wildcard vhost/cPanel `*.itirof.com` subdomain to the same `public/` document root, and include `itirof.com,*.itirof.com` in `TRUSTED_HOSTS` and `SECURITY_ALLOWED_HOSTS`.
