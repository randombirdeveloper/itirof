<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

final class UploadException extends FrameworkException
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_UPLOAD_INVALID,
        HttpStatus $status = HttpStatus::UNPROCESSABLE_ENTITY,
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, $status, $context, $previous);
    }
}
