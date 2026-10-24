<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\HttpStatus;
use App\Enums\LangKey;
use Throwable;

interface ErrorHandlerInterface
{
    public function report(Throwable $exception, string $requestId = ''): void;

    public function resolveLangKey(Throwable $exception): LangKey;

    public function resolveStatus(Throwable $exception): HttpStatus;

    public function toSafePayload(Throwable $exception, string $translatedMessage): array;
}
