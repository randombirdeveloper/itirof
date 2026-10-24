<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

final class RateLimitException extends FrameworkException
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_TOO_MANY_REQUESTS,
        array $context = [],
        public readonly int $retryAfter = 60,
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, HttpStatus::TOO_MANY_REQUESTS, $context, $previous);
    }
}
