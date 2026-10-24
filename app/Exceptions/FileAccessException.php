<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

final class FileAccessException extends FrameworkException
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_FILE_OUTSIDE_ROOT,
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, HttpStatus::FORBIDDEN, $context, $previous);
    }
}
