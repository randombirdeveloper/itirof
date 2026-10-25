# Docker and Infrastructure

Docker is the primary deployment target. For classic non-Docker hosting (cPanel, Plesk, shared hosting, or bare VPS), see `deploy/hosting/` and `docs/HOSTING.md`. Configuration files contain **no comments** (see `agent.md`). Image versions are pinned, containers run as non-root, and secrets never enter images.

---

## 1. Services

| Service | Image base | Role | Exposed |
|---|---|---|---|
| `nginx` | nginx unprivileged | TLS termination (or behind a proxy), static files, FastCGI to PHP | Host HTTP/HTTPS |
| `php` | official php fpm alpine, latest patched | Application under PHP-FPM only | Internal only |
| `mariadb` | official mariadb, current LTS | Database | Internal only |
| `redis` | official redis alpine | Cache, sessions, rate limits | Internal only |
| `phpmyadmin` | official phpmyadmin | Database UI | `dev` profile, localhost only |

---

## 2. Layout

```
docker/
├── php/
│   ├── Dockerfile
│   ├── php.ini
│   └── php-fpm.conf
├── nginx/
│   ├── Dockerfile
│   └── default.conf
├── mariadb/
│   └── my.cnf
├── redis/
│   └── redis.conf
docker-compose.yml
docker-compose.override.yml
docker-compose.prod.yml
.env.example
secrets/
```

`secrets/` is git-ignored. `.env.example` lists variable names with safe placeholder values and no comments.

---

## 3. Environment Variables

| Variable | Purpose |
|---|---|
| `APP_ENV` | `local`, `testing`, `production` |
| `PHP_IMAGE_TAG` | Exact PHP image tag |
| `NGINX_IMAGE_TAG` | Exact nginx image tag |
| `MARIADB_IMAGE_TAG` | Exact MariaDB image tag |
| `REDIS_IMAGE_TAG` | Exact Redis image tag |
| `HTTP_PORT` | Host HTTP port |
| `DB_NAME` | Database name |
| `DB_USER` | Application database user |

Passwords and keys are **Docker secrets** (`secrets/db_password.txt`, `secrets/db_root_password.txt`, `secrets/redis_password.txt`, `secrets/app_key.txt`), not environment values.

---

## 4. Compose File

```yaml
name: framework

services:
  nginx:
    build:
      context: .
      dockerfile: docker/nginx/Dockerfile
      args:
        NGINX_IMAGE_TAG: ${NGINX_IMAGE_TAG}
    ports:
      - "${HTTP_PORT}:8080"
    volumes:
      - ./public:/var/www/html/public:ro
    depends_on:
      php:
        condition: service_healthy
    networks:
      - edge
      - backend
    read_only: true
    tmpfs:
      - /tmp
    cap_drop:
      - ALL
    security_opt:
      - no-new-privileges:true

  php:
    build:
      context: .
      dockerfile: docker/php/Dockerfile
      args:
        PHP_IMAGE_TAG: ${PHP_IMAGE_TAG}
    environment:
      APP_ENV: ${APP_ENV}
      DB_HOST: mariadb
      DB_NAME: ${DB_NAME}
      DB_USER: ${DB_USER}
      REDIS_HOST: redis
    secrets:
      - db_password
      - redis_password
      - app_key
    volumes:
      - ./:/var/www/html
      - storage:/var/www/html/storage
    depends_on:
      mariadb:
        condition: service_healthy
      redis:
        condition: service_healthy
    networks:
      - backend
    cap_drop:
      - ALL
    security_opt:
      - no-new-privileges:true
    healthcheck:
      test: ["CMD-SHELL", "SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q pong"]
      interval: 10s
      timeout: 3s
      retries: 5

  mariadb:
    image: mariadb:${MARIADB_IMAGE_TAG}
    environment:
      MARIADB_DATABASE: ${DB_NAME}
      MARIADB_USER: ${DB_USER}
      MARIADB_PASSWORD_FILE: /run/secrets/db_password
      MARIADB_ROOT_PASSWORD_FILE: /run/secrets/db_root_password
    secrets:
      - db_password
      - db_root_password
    volumes:
      - db_data:/var/lib/mysql
      - ./docker/mariadb/my.cnf:/etc/mysql/conf.d/app.cnf:ro
    networks:
      - backend
    security_opt:
      - no-new-privileges:true
    healthcheck:
      test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
      interval: 10s
      timeout: 5s
      retries: 10

  redis:
    image: redis:${REDIS_IMAGE_TAG}
    command: ["sh", "-c", "exec redis-server /usr/local/etc/redis/redis.conf --requirepass \"$$(cat /run/secrets/redis_password)\""]
    secrets:
      - redis_password
    volumes:
      - redis_data:/data
      - ./docker/redis/redis.conf:/usr/local/etc/redis/redis.conf:ro
    networks:
      - backend
    cap_drop:
      - ALL
    security_opt:
      - no-new-privileges:true
    healthcheck:
      test: ["CMD-SHELL", "REDISCLI_AUTH=$$(cat /run/secrets/redis_password) redis-cli ping | grep -q PONG"]
      interval: 10s
      timeout: 3s
      retries: 5

  phpmyadmin:
    image: phpmyadmin:${PHPMYADMIN_IMAGE_TAG}
    profiles:
      - dev
    environment:
      PMA_HOST: mariadb
    ports:
      - "127.0.0.1:8081:80"
    depends_on:
      mariadb:
        condition: service_healthy
    networks:
      - backend

networks:
  edge:
  backend:
    internal: true

volumes:
  db_data:
  redis_data:
  storage:

secrets:
  db_password:
    file: ./secrets/db_password.txt
  db_root_password:
    file: ./secrets/db_root_password.txt
  redis_password:
    file: ./secrets/redis_password.txt
  app_key:
    file: ./secrets/app_key.txt
```

Notes:

- `backend` is an internal network: MariaDB and Redis have no route to or from the outside.
- `nginx` is the only service joined to both networks.
- In production, the code volume mount is replaced by files baked into the image through `docker-compose.prod.yml`, and `phpmyadmin` is absent.

---

## 5. PHP Image

```dockerfile
ARG PHP_IMAGE_TAG
FROM php:${PHP_IMAGE_TAG} AS base

RUN apk add --no-cache fcgi \
    && docker-php-ext-install pdo_mysql opcache \
    && addgroup -g 10001 app \
    && adduser -D -u 10001 -G app app

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

USER app

EXPOSE 9000

CMD ["php-fpm"]
```

Rules:

- Runs as the `app` user, never root.
- Only the extensions the framework needs are installed (add `redis` through PECL or the extension package in the same step).
- Hardening settings come from `docker/php/php.ini` (see `docs/SECURITY.md`).
- Composer, build tools, and dev packages are absent from the production stage (multi-stage build).

`php-fpm.conf`:

```ini
[www]
user = app
group = app
listen = 9000
pm = dynamic
pm.max_children = 20
pm.start_servers = 4
pm.min_spare_servers = 2
pm.max_spare_servers = 6
pm.max_requests = 500
ping.path = /ping
ping.response = pong
clear_env = yes
catch_workers_output = yes
```

---

## 6. nginx

```nginx
server {
    listen 8080;
    server_name _;
    root /var/www/html/public;
    index index.php;
    server_tokens off;
    client_max_body_size 10m;

    location / {
        try_files $uri /index.php$is_args$args;
    }

    location = /index.php {
        include fastcgi_params;
        fastcgi_pass php:9000;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_param DOCUMENT_ROOT $document_root;
        fastcgi_read_timeout 30s;
    }

    location ~ \.php$ {
        return 404;
    }

    location ~ /\. {
        deny all;
    }

    location ~* \.(?:css|js|woff2|png|jpg|jpeg|gif|svg|webp)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        access_log off;
    }
}
```

Only `index.php` is ever passed to PHP-FPM. Every other `.php` URL is a 404, uploads never execute, and dotfiles are blocked. TLS terminates here or at the proxy in front; plain HTTP is for local development only, and production redirects to HTTPS with HSTS. When `vendor/franchise` (`extensions/franchise`) is attached, `server_name _;` (or `server_name itirof.com *.itirof.com;`) forwards all wildcard subdomains (`ege.itirof.com`, `ytu.itirof.com`) to the same PHP-FPM pool where `HookName::SITE_RESOLVE` resolves the active `SiteContext`.

---

## 7. MariaDB and Redis

`docker/mariadb/my.cnf`:

```ini
[mysqld]
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci
sql_mode = STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION
skip_name_resolve = 1
local_infile = 0
max_connections = 100
```

`docker/redis/redis.conf`:

```
appendonly yes
protected-mode yes
maxmemory 256mb
maxmemory-policy allkeys-lru
rename-command FLUSHALL ""
rename-command FLUSHDB ""
rename-command CONFIG ""
```

- The application database user has only the privileges it needs (no `FILE`, no `SUPER`).
- Use separate Redis databases or key prefixes for cache, sessions, and rate limits.
- Redis keys come from the `CacheKey` enum.

---

## 8. Profiles and Overrides

| File | Purpose |
|---|---|
| `docker-compose.yml` | Base services |
| `docker-compose.override.yml` | Local development: bind mounts, debug-friendly settings, dev profile |
| `docker-compose.prod.yml` | Production: baked code, no phpMyAdmin, resource limits |

Commands:

```bash
docker compose up -d --build
docker compose --profile dev up -d
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d
docker compose exec php composer test
docker compose exec php bin/console migrate
```

---

## 9. Hardening Checklist

- [ ] Image tags pinned to exact versions, digests in CI
- [ ] Images scanned in CI
- [ ] Non-root users in `php` and `nginx`
- [ ] `cap_drop: ALL` where possible, `no-new-privileges`
- [ ] Read-only root filesystem for `nginx`, writable volumes only where needed
- [ ] Database and Redis only on the internal network
- [ ] Redis password set; dangerous commands disabled
- [ ] Secrets from Docker secrets, none in images or compose environment
- [ ] Health checks on every service, `depends_on` with `service_healthy`
- [ ] phpMyAdmin only in `dev` profile and bound to localhost
- [ ] Resource limits set in production
- [ ] No comments in any configuration file
- [ ] Persistent data on named volumes, with a documented backup procedure

---

## 10. Updating

1. Review upstream release notes and security advisories.
2. Bump the pinned tag in `.env`.
3. Rebuild images and run the full test suite.
4. Scan images and run `composer audit`.
5. Update the stack table in `MEMORY.md`.
6. Commit with type `build` or `security`.
