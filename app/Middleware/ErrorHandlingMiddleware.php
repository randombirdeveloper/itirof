<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\Response\ErrorResponse;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Exceptions\RateLimitException;
use App\Exceptions\ValidationException;
use App\Http\JsonResponder;
use App\I18n\Translator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

#[MiddlewareMeta(name: MiddlewareName::ERROR_HANDLING, priority: 10, group: MiddlewareGroup::GLOBAL)]
final readonly class ErrorHandlingMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ErrorHandlerInterface $errorHandler,
        private JsonResponder $responder = new JsonResponder(),
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (Throwable $exception) {
            $requestId = $request->getAttribute('request_id');
            $this->errorHandler->report($exception, is_string($requestId) ? $requestId : '');

            $status = $this->errorHandler->resolveStatus($exception);
            $langKey = $this->errorHandler->resolveLangKey($exception);
            $translator = $request->getAttribute('translator') ?? $this->translator;
            $translated = is_object($translator) && method_exists($translator, 'get')
                ? $translator->get($langKey)
                : null;
            $message = is_string($translated) ? $translated : $langKey->value;

            $errors = $exception instanceof ValidationException ? $exception->errors : [];
            $dto = new ErrorResponse($status->value, $langKey->value, $message, $errors);
            $response = $this->responder->respond($dto, $status);

            if ($exception instanceof RateLimitException) {
                return $response->withHeader('Retry-After', (string) $exception->retryAfter);
            }

            return $response;
        }
    }
}
