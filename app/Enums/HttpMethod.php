<?php

declare(strict_types=1);

namespace App\Enums;

enum HttpMethod: string
{
    case GET = 'GET';
    case POST = 'POST';
    case PUT = 'PUT';
    case PATCH = 'PATCH';
    case DELETE = 'DELETE';
    case OPTIONS = 'OPTIONS';
    case HEAD = 'HEAD';

    public function isStateChanging(): bool
    {
        return match ($this) {
            self::POST, self::PUT, self::PATCH, self::DELETE => true,
            self::GET, self::OPTIONS, self::HEAD => false,
        };
    }

    public function label(): string
    {
        return $this->value;
    }
}
