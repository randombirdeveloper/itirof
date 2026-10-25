<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Psr\SimpleCache\InvalidArgumentException;
use Throwable;

final class CacheException extends FrameworkException implements InvalidArgumentException
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_CACHE_INVALID_KEY,
        HttpStatus $status = HttpStatus::INTERNAL_SERVER_ERROR,
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, $status, $context, $previous);
    }
}
