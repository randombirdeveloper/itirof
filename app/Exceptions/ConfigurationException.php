<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

final class ConfigurationException extends FrameworkException
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_CONFIG_INVALID,
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, HttpStatus::INTERNAL_SERVER_ERROR, $context, $previous);
    }
}
