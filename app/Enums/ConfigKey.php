<?php

declare(strict_types=1);

namespace App\Enums;

enum ConfigKey: string
{
    case APP_NAME = 'app.name';
    case APP_ENV = 'app.env';
    case APP_DEBUG = 'app.debug';
    case APP_URL = 'app.url';
    case SITE_URL = 'app.site_url';
    case ASSETS_URL = 'app.assets_url';
    case UPLOADS_URL = 'app.uploads_url';
    case UPLOAD_DIR = 'app.upload_dir';
    case ADMIN_DIR = 'app.admin_dir';
    case TRUSTED_HOSTS = 'app.trusted_hosts';
    case APP_LOCALE = 'app.locale';
    case APP_FALLBACK_LOCALE = 'app.fallback_locale';
    case APP_SUPPORTED_LOCALES = 'app.supported_locales';
    case APP_TIMEZONE = 'app.timezone';
    case APP_KEY = 'app.key';
    case DB_DRIVER = 'database.driver';
    case DB_HOST = 'database.host';
    case DB_PORT = 'database.port';
    case DB_NAME = 'database.name';
    case DB_USER = 'database.user';
    case DB_PASSWORD = 'database.password';
    case CACHE_DRIVER = 'cache.driver';
    case REDIS_HOST = 'redis.host';
    case REDIS_PORT = 'redis.port';
    case REDIS_PASSWORD = 'redis.password';
    case REDIS_DATABASE = 'redis.database';
    case SECURITY_ALLOWED_HOSTS = 'security.allowed_hosts';
    case SECURITY_OUTBOUND_HOSTS = 'security.outbound_hosts';
    case SECURITY_TRUSTED_PROXIES = 'security.trusted_proxies';
    case SECURITY_RATE_LIMIT = 'security.rate_limit';
    case SECURITY_AUTH_RATE_LIMIT = 'security.auth_rate_limit';
    case SECURITY_SESSION_TTL = 'security.session_ttl';
    case SECURITY_SESSION_IDLE_TTL = 'security.session_idle_ttl';
    case VIEW_ACTIVE_THEME = 'view.active_theme';
    case VIEW_ADMIN_THEME = 'view.admin_theme';
    case VIEW_THEME_DEFAULTS = 'view.theme_defaults';
    case MIDDLEWARE_ACTIVE = 'middleware.active';
    case ROUTES_LOCKED = 'routes.locked';
    case AUTH_ALLOW_REGISTRATION = 'auth.allow_registration';
    case AUTH_ALLOW_LOGIN = 'auth.allow_login';
    case QUEUE_DRIVER = 'queue.driver';
    case QUEUE_MAX_ATTEMPTS = 'queue.max_attempts';
    case QUEUE_BACKOFF_SECONDS = 'queue.backoff_seconds';
    case ASSETS_BUNDLE = 'assets.bundle';
    case CACHE_REVALIDATE_SECONDS = 'cache.revalidate_seconds';

    public function label(): string
    {
        return LangKey::CONFIG_KEY_LABEL->value;
    }
}
