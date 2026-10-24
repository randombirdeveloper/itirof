<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

final class AuthorizationException extends FrameworkException
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_FORBIDDEN,
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, HttpStatus::FORBIDDEN, $context, $previous);
    }
}
