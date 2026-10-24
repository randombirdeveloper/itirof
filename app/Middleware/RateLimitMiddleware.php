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
        $ip = $this->resolveClientIp($request);
        $isAuth = $this->isAuthRoute($request->getUri()->getPath());
        $bucket = $isAuth ? 'auth:' . $ip : $ip . ':' . strtoupper($request->getMethod());
        $limit = $isAuth
            ? $this->config->getInt(ConfigKey::SECURITY_AUTH_RATE_LIMIT, 5)
            : $this->config->getInt(ConfigKey::SECURITY_RATE_LIMIT, 60);

        $remaining = $this->limiter->hit($bucket, $limit, 60);

        $response = $handler->handle($request);

        return $response
            ->withHeader('X-RateLimit-Limit', (string) $limit)
            ->withHeader('X-RateLimit-Remaining', (string) $remaining);
    }

    private function resolveClientIp(ServerRequestInterface $request): string
    {
        $serverParams = $request->getServerParams();
        $remoteAddr = is_string($serverParams['REMOTE_ADDR'] ?? null) && $serverParams['REMOTE_ADDR'] !== ''
            ? trim($serverParams['REMOTE_ADDR'])
            : '127.0.0.1';

        $trustedProxies = array_map(
            static fn(mixed $p): string => is_string($p) ? trim($p) : '',
            $this->config->getArray(ConfigKey::SECURITY_TRUSTED_PROXIES),
        );

        if ($trustedProxies !== [] && in_array($remoteAddr, $trustedProxies, true)) {
            $forwarded = $request->getHeaderLine('X-Forwarded-For');
            if ($forwarded === '' && is_string($serverParams['HTTP_X_FORWARDED_FOR'] ?? null)) {
                $forwarded = $serverParams['HTTP_X_FORWARDED_FOR'];
            }
            if ($forwarded !== '') {
                $parts = explode(',', $forwarded);
                $candidate = trim($parts[0]);
                if (filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
                    return $candidate;
                }
            }
        }

        return $remoteAddr;
    }

    private function isAuthRoute(string $path): bool
    {
        $trimmed = strtolower(trim($path, '/'));

        return preg_match('#^(?:[a-z]{2}/)?(?:login|giris|register|kayit|logout|cikis)$#', $trimmed) === 1;
    }
}
