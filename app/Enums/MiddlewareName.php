<?php

declare(strict_types=1);

namespace App\Enums;

enum MiddlewareName: string
{
    case ERROR_HANDLING = 'error_handling';
    case SECURITY_HEADERS = 'security_headers';
    case LOCALE = 'locale';
    case SESSION = 'session';
    case RATE_LIMIT = 'rate_limit';
    case CSRF = 'csrf';
    case AUTHENTICATION = 'authentication';
    case AUTHORIZATION = 'authorization';
    case PAGE_CACHE = 'page_cache';
    case LOGGING = 'logging';

    public function label(): string
    {
        return $this->value;
    }
}
