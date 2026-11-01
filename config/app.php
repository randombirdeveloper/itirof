<?php

declare(strict_types=1);

use App\Config\EnvironmentLoader;
use App\Config\FileConfig;
use App\Enums\CacheDriver;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\Locale;
use App\Enums\QueueDriver;

$env = new EnvironmentLoader();
$rawEnv = $env->get('APP_ENV', Environment::LOCAL->value);
$environment = Environment::tryFrom($rawEnv) ?? throw new \App\Exceptions\ConfigException(\App\Enums\LangKey::ERROR_CONFIG_INVALID, ['env' => $rawEnv]);
$isProduction = $environment === Environment::PRODUCTION;
$cacheDriver = CacheDriver::tryFrom($env->get('CACHE_DRIVER', CacheDriver::REDIS->value)) ?? CacheDriver::REDIS;
$queueDriver = QueueDriver::tryFrom($env->get('QUEUE_DRIVER', QueueDriver::DATABASE->value)) ?? QueueDriver::DATABASE;
$siteUrl = $env->get('SITE_URL', $env->get('APP_URL', FileConfig::SITE_URL));

return [
    ConfigKey::APP_NAME->value => 'itirof',
    ConfigKey::APP_ENV->value => $environment->value,
    ConfigKey::APP_DEBUG->value => !$isProduction,
    ConfigKey::APP_URL->value => $env->get('APP_URL', $siteUrl),
    ConfigKey::SITE_URL->value => $siteUrl,
    ConfigKey::ASSETS_URL->value => $env->get('ASSETS_URL', FileConfig::ASSETS_URL),
    ConfigKey::UPLOADS_URL->value => $env->get('UPLOADS_URL', FileConfig::UPLOADS_URL),
    ConfigKey::UPLOAD_DIR->value => $env->get('UPLOAD_DIR', FileConfig::UPLOAD_DIR),
    ConfigKey::ADMIN_DIR->value => $env->get('ADMIN_DIR', FileConfig::ADMIN_DIR),
    ConfigKey::TRUSTED_HOSTS->value => array_values(array_filter(array_map('trim', explode(',', $env->get('TRUSTED_HOSTS', 'localhost,127.0.0.1,*.localhost'))))),
    ConfigKey::APP_LOCALE->value => $env->get('APP_LOCALE', Locale::EN->value),
    ConfigKey::APP_FALLBACK_LOCALE->value => $env->get('APP_FALLBACK_LOCALE', Locale::EN->value),
    ConfigKey::APP_SUPPORTED_LOCALES->value => [Locale::EN->value, Locale::TR->value],
    ConfigKey::APP_TIMEZONE->value => $env->get('APP_TIMEZONE', 'UTC'),
    ConfigKey::APP_KEY->value => $env->secret('app_key', EnvironmentLoader::DEFAULT_APP_KEY, $isProduction),
    ConfigKey::DB_DRIVER->value => $env->get('DB_DRIVER', $environment === Environment::TESTING ? 'sqlite' : 'mysql'),
    ConfigKey::DB_HOST->value => $env->get('DB_HOST', 'mariadb'),
    ConfigKey::DB_PORT->value => (int) $env->get('DB_PORT', '3306'),
    ConfigKey::DB_NAME->value => $env->get('DB_NAME', $environment === Environment::TESTING ? ':memory:' : 'itirof'),
    ConfigKey::DB_USER->value => $env->get('DB_USER', 'itirof_user'),
    ConfigKey::DB_PASSWORD->value => $env->secret('db_password', '', $isProduction),
    ConfigKey::CACHE_DRIVER->value => $cacheDriver->value,
    ConfigKey::REDIS_HOST->value => $env->get('REDIS_HOST', 'redis'),
    ConfigKey::REDIS_PORT->value => (int) $env->get('REDIS_PORT', '6379'),
    ConfigKey::REDIS_PASSWORD->value => $env->secret('redis_password', '', $isProduction && $cacheDriver === CacheDriver::REDIS),
    ConfigKey::REDIS_DATABASE->value => (int) $env->get('REDIS_DATABASE', '0'),
    ConfigKey::SECURITY_ALLOWED_HOSTS->value => array_values(array_filter(array_map('trim', explode(',', $env->get('SECURITY_ALLOWED_HOSTS', 'localhost,127.0.0.1'))))),
    ConfigKey::SECURITY_OUTBOUND_HOSTS->value => ['api.example.com'],
    ConfigKey::SECURITY_TRUSTED_PROXIES->value => array_values(array_filter(array_map('trim', explode(',', $env->get('SECURITY_TRUSTED_PROXIES', ''))))),
    ConfigKey::SECURITY_RATE_LIMIT->value => 60,
    ConfigKey::SECURITY_AUTH_RATE_LIMIT->value => 5,
    ConfigKey::SECURITY_SESSION_TTL->value => max(7200, (int) $env->get('SESSION_TTL', $isProduction ? '43200' : '86400')),
    ConfigKey::SECURITY_SESSION_IDLE_TTL->value => max(1800, (int) $env->get('SESSION_IDLE_TTL', $isProduction ? '14400' : '43200')),
    ConfigKey::VIEW_ACTIVE_THEME->value => $env->get('VIEW_ACTIVE_THEME', 'default'),
    ConfigKey::VIEW_ADMIN_THEME->value => $env->get('VIEW_ADMIN_THEME', 'admin-default'),
    ConfigKey::VIEW_THEME_DEFAULTS->value => [
        'mode' => \App\Enums\ThemeSurfaceMode::LIGHT->value,
        'accent' => \App\Enums\ThemeAccentPalette::CRIMSON->value,
        'font' => \App\Enums\ThemeFontStyle::DYNAMIC->value,
        'nav' => \App\Enums\ThemeNavigationStyle::HEADER->value,
        'columns' => \App\Enums\ThemeColumnLayout::DOUBLE->value,
    ],
    ConfigKey::MIDDLEWARE_ACTIVE->value => [
        'error_handling',
        'security_headers',
        'locale',
        'session',
        'rate_limit',
        'csrf',
        'authentication',
        'authorization',
        'page_cache',
        'logging',
    ],
    ConfigKey::ROUTES_LOCKED->value => [],
    ConfigKey::AUTH_ALLOW_REGISTRATION->value => $env->get('AUTH_ALLOW_REGISTRATION', 'true') !== 'false',
    ConfigKey::AUTH_ALLOW_LOGIN->value => $env->get('AUTH_ALLOW_LOGIN', 'true') !== 'false',
    ConfigKey::QUEUE_DRIVER->value => $queueDriver->value,
    ConfigKey::QUEUE_MAX_ATTEMPTS->value => max(1, (int) $env->get('QUEUE_MAX_ATTEMPTS', '3')),
    ConfigKey::QUEUE_BACKOFF_SECONDS->value => max(1, (int) $env->get('QUEUE_BACKOFF_SECONDS', '5')),
    ConfigKey::ASSETS_BUNDLE->value => $env->get('ASSETS_BUNDLE', 'true') === 'true',
    ConfigKey::CACHE_REVALIDATE_SECONDS->value => max(0, (int) $env->get('CACHE_REVALIDATE_SECONDS', $isProduction ? '3600' : '60')),
];
