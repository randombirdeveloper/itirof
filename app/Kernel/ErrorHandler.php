<?php

declare(strict_types=1);

namespace App\Kernel;

use App\Contracts\ConfigInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\LogChannel;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Exceptions\CsrfException;
use App\Exceptions\FileAccessException;
use App\Exceptions\FrameworkException;
use App\Exceptions\RateLimitException;
use App\Exceptions\SecurityException;
use App\Exceptions\ValidationException;
use Throwable;

final readonly class ErrorHandler implements ErrorHandlerInterface
{
    public function __construct(
        private LoggerFactoryInterface $loggerFactory,
        private ConfigInterface $config,
    ) {}

    public function report(Throwable $exception, string $requestId = ''): void
    {
        $channel = $this->isSecurityException($exception) ? LogChannel::SECURITY : LogChannel::ERROR;
        $key = $this->resolveLangKey($exception);
        $status = $this->resolveStatus($exception);

        $context = [
            'exception_class' => $exception::class,
            'status' => $status->value,
            'lang_key' => $key->value,
            'request_id' => $requestId,
        ];

        if ($exception instanceof FrameworkException && $exception->context !== []) {
            $context['details'] = $exception->context;
        }

        $this->loggerFactory->channel($channel)->error($key->value, $context);
    }

    public function resolveLangKey(Throwable $exception): LangKey
    {
        if ($exception instanceof FrameworkException) {
            return $exception->langKey;
        }

        return LangKey::ERROR_INTERNAL;
    }

    public function resolveStatus(Throwable $exception): HttpStatus
    {
        if ($exception instanceof FrameworkException) {
            return $exception->status;
        }

        return HttpStatus::INTERNAL_SERVER_ERROR;
    }

    public function toSafePayload(Throwable $exception, string $translatedMessage): array
    {
        $status = $this->resolveStatus($exception);
        $langKey = $this->resolveLangKey($exception);

        $payload = [
            'status' => $status->value,
            'error' => $langKey->value,
            'message' => $translatedMessage,
        ];

        if ($exception instanceof ValidationException) {
            $payload['errors'] = $exception->errors;
        }

        if (
            $this->config->environment() !== Environment::PRODUCTION
            && $this->config->getBool(ConfigKey::APP_DEBUG, false)
        ) {
            $payload['exception'] = $exception::class;
        }

        return $payload;
    }

    private function isSecurityException(Throwable $exception): bool
    {
        return $exception instanceof AuthenticationException
            || $exception instanceof AuthorizationException
            || $exception instanceof CsrfException
            || $exception instanceof RateLimitException
            || $exception instanceof FileAccessException
            || $exception instanceof SecurityException;
    }
}
