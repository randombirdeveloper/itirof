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

    public function build(string $identifier, string $host = 'localhost', Locale $locale = Locale::EN): string
    {
        $safeHost = (string) preg_replace('/[^a-zA-Z0-9._-]/', '_', strtolower($host));
        $safeId = (string) preg_replace('/[^a-zA-Z0-9._-]/', '_', $identifier);

        return $safeHost . '.' . $locale->value . '.' . $this->value . '.' . $safeId;
    }
    public function label(): string
    {
        return $this->value;
    }
}
