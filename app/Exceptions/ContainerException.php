<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Psr\Container\ContainerExceptionInterface;
use Throwable;

final class ContainerException extends FrameworkException implements ContainerExceptionInterface
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_CONTAINER_UNRESOLVABLE,
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, HttpStatus::INTERNAL_SERVER_ERROR, $context, $previous);
    }
}
