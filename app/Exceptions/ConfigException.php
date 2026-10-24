<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

final class ConfigException extends FrameworkException
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_CONFIG_INVALID,
        array $parameters = [],
        HttpStatus $status = HttpStatus::INTERNAL_SERVER_ERROR,
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, $status, $parameters, $previous);
    }
}
