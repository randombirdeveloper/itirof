<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

final class DatabaseException extends FrameworkException
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_DATABASE_QUERY,
        HttpStatus $status = HttpStatus::INTERNAL_SERVER_ERROR,
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, $status, $context, $previous);
    }
}
