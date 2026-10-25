<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Psr\Container\NotFoundExceptionInterface;
use Throwable;

final class ServiceNotFoundException extends FrameworkException implements NotFoundExceptionInterface
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_CONTAINER_NOT_FOUND,
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, HttpStatus::INTERNAL_SERVER_ERROR, $context, $previous);
    }
}
