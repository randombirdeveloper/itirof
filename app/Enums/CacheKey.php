<?php

declare(strict_types=1);

namespace App\Enums;

enum CacheKey: string
{
    case SESSION = 'session';
    case RATE_LIMIT = 'rate_limit';
    case USER_PERMISSIONS = 'user_permissions';
    case ROUTES = 'routes';
    case TRANSLATIONS = 'translations';
    case VIEW = 'view';
    case COMPONENTS = 'components';
    case THEME_SETTINGS = 'theme_settings';
    case SITE_SETTINGS = 'site_settings';
    case QUEUE = 'queue';

    public function build(string $identifier, string $host = 'localhost', Locale $locale = Locale::EN): string
    {
        $safeHost = (string) preg_replace('/[^a-zA-Z0-9._-]/', '_', strtolower($host));
        $safeId = (string) preg_replace('/[^a-zA-Z0-9._-]/', '_', $identifier);
        if ($safeId !== $identifier) {
            $safeId .= '_' . substr(hash('sha256', $identifier), 0, 12);
        }
        $scopeLocale = match ($this) {
            self::SESSION, self::RATE_LIMIT, self::USER_PERMISSIONS, self::THEME_SETTINGS, self::SITE_SETTINGS, self::QUEUE => Locale::EN->value,
            default => $locale->value,
        };

        return $safeHost . '.' . $scopeLocale . '.' . $this->value . '.' . $safeId;
    }
    public function label(): string
    {
        return $this->value;
    }
}
