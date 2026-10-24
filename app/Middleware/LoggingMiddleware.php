<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Contracts\LoggerFactoryInterface;
use App\Enums\LangKey;
use App\Enums\LogChannel;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::LOGGING, priority: 90, group: MiddlewareGroup::GLOBAL)]
final readonly class LoggingMiddleware implements MiddlewareInterface
{
    public function __construct(
        private LoggerFactoryInterface $loggerFactory,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $requestId = $request->getAttribute('request_id');
        if (!is_string($requestId) || $requestId === '') {
            $requestId = bin2hex(random_bytes(8));
            $request = $request->withAttribute('request_id', $requestId);
        }

        $response = $handler->handle($request);

        $this->loggerFactory->channel(LogChannel::HTTP)->info(LangKey::COMMON_STATUS_OK->value, [
            'request_id' => $requestId,
            'method' => $request->getMethod(),
            'path' => $request->getUri()->getPath(),
            'status' => $response->getStatusCode(),
        ]);

        return $response->withHeader('X-Request-Id', $requestId);
    }
}
