<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

final class ValidationException extends FrameworkException
{
    public function __construct(
        public readonly array $errors = [],
        LangKey $langKey = LangKey::ERROR_VALIDATION,
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, HttpStatus::UNPROCESSABLE_ENTITY, $this->errors, $previous);
    }
}
