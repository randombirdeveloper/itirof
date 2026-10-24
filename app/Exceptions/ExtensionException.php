<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

final class ExtensionException extends FrameworkException
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_EXTENSION_INVALID,
        HttpStatus $status = HttpStatus::UNPROCESSABLE_ENTITY,
        array $parameters = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, $status, $parameters, $previous);
    }
}
