<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\RateLimiterInterface;
use App\Enums\ConfigKey;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Security\RateLimiter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::RATE_LIMIT, priority: 50, group: MiddlewareGroup::GLOBAL)]
final readonly class RateLimitMiddleware implements MiddlewareInterface
{
    public function __construct(
        private RateLimiterInterface $limiter = new RateLimiter(),
        private ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $serverParams = $request->getServerParams();
        $ip = is_string($serverParams['REMOTE_ADDR'] ?? null) ? $serverParams['REMOTE_ADDR'] : '127.0.0.1';
        $bucket = $ip . ':' . strtoupper($request->getMethod());
        $limit = $this->config->getInt(ConfigKey::SECURITY_RATE_LIMIT, 60);

        $remaining = $this->limiter->hit($bucket, $limit, 60);

        $response = $handler->handle($request);

        return $response
            ->withHeader('X-RateLimit-Limit', (string) $limit)
            ->withHeader('X-RateLimit-Remaining', (string) $remaining);
    }
}
