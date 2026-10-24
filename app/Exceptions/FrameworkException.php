<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use RuntimeException;
use Throwable;

abstract class FrameworkException extends RuntimeException
{
    public function __construct(
        public readonly LangKey $langKey,
        public readonly HttpStatus $status = HttpStatus::INTERNAL_SERVER_ERROR,
        public readonly array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($this->langKey->value, $this->status->value, $previous);
    }
}
