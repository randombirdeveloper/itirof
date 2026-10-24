<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

final class SecurityException extends FrameworkException
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_SSRF_BLOCKED,
        HttpStatus $status = HttpStatus::BAD_REQUEST,
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, $status, $context, $previous);
    }
}
