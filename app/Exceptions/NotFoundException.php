<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

final class NotFoundException extends FrameworkException
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_NOT_FOUND,
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, HttpStatus::NOT_FOUND, $context, $previous);
    }
}
