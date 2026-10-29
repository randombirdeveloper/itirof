<?php

declare(strict_types=1);

namespace App\Enums;

enum HttpStatus: int
{
    case OK = 200;
    case CREATED = 201;
    case NO_CONTENT = 204;
    case NOT_MODIFIED = 304;
    case FOUND = 302;
    case BAD_REQUEST = 400;
    case UNAUTHORIZED = 401;
    case FORBIDDEN = 403;
    case NOT_FOUND = 404;
    case METHOD_NOT_ALLOWED = 405;
    case CONFLICT = 409;
    case UNPROCESSABLE_ENTITY = 422;
    case TOO_MANY_REQUESTS = 429;
    case INTERNAL_SERVER_ERROR = 500;
    case SERVICE_UNAVAILABLE = 503;

    public function label(): string
    {
        return match ($this) {
            self::OK => LangKey::HTTP_OK->value,
            self::CREATED => LangKey::HTTP_CREATED->value,
            self::NO_CONTENT => LangKey::HTTP_NO_CONTENT->value,
            self::NOT_MODIFIED => LangKey::HTTP_NOT_MODIFIED->value,
            self::FOUND => LangKey::HTTP_FOUND->value,
            self::BAD_REQUEST => LangKey::HTTP_BAD_REQUEST->value,
            self::UNAUTHORIZED => LangKey::HTTP_UNAUTHORIZED->value,
            self::FORBIDDEN => LangKey::HTTP_FORBIDDEN->value,
            self::NOT_FOUND => LangKey::HTTP_NOT_FOUND->value,
            self::METHOD_NOT_ALLOWED => LangKey::HTTP_METHOD_NOT_ALLOWED->value,
            self::CONFLICT => LangKey::HTTP_CONFLICT->value,
            self::UNPROCESSABLE_ENTITY => LangKey::HTTP_UNPROCESSABLE_ENTITY->value,
            self::TOO_MANY_REQUESTS => LangKey::HTTP_TOO_MANY_REQUESTS->value,
            self::INTERNAL_SERVER_ERROR => LangKey::HTTP_INTERNAL_SERVER_ERROR->value,
            self::SERVICE_UNAVAILABLE => LangKey::HTTP_SERVICE_UNAVAILABLE->value,
        };
    }
}
