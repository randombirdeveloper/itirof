<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\LangKey;
use Psr\Container\NotFoundExceptionInterface;
use Throwable;

final class ServiceNotFoundException extends ContainerException implements NotFoundExceptionInterface
{
    public function __construct(
        LangKey $langKey = LangKey::ERROR_CONTAINER_NOT_FOUND,
        array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($langKey, $context, $previous);
    }
}
