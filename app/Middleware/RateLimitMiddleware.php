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
use App\Enums\RouteName;
use App\Http\Routing\RouteMatch;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::RATE_LIMIT, priority: 50, group: MiddlewareGroup::GLOBAL)]
final readonly class RateLimitMiddleware implements MiddlewareInterface
{
    private const array AUTH_ROUTE_NAMES = [
        RouteName::AUTH_LOGIN->value,
        RouteName::AUTH_REGISTER->value,
        RouteName::AUTH_LOGOUT->value,
        RouteName::ADMIN_LOGIN_ACTION->value,
        RouteName::ADMIN_FORGOT_PASSWORD_ACTION->value,
        RouteName::ADMIN_RESET_PASSWORD_ACTION->value,
    ];

    public function __construct(
        private RateLimiterInterface $limiter,
        private ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $ip = $this->resolveClientIp($request);
        $request = $request->withAttribute('client_ip', $ip);
        if ($this->isFromTrustedProxy($request) && strtolower(trim($request->getHeaderLine('X-Forwarded-Proto'))) === 'https') {
            $request = $request->withUri($request->getUri()->withScheme('https'), true);
        }

        $isAuth = $this->isAuthRoute($request);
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

    private function isFromTrustedProxy(ServerRequestInterface $request): bool
    {
        $serverParams = $request->getServerParams();
        $remoteAddr = is_string($serverParams['REMOTE_ADDR'] ?? null) && $serverParams['REMOTE_ADDR'] !== ''
            ? trim($serverParams['REMOTE_ADDR'])
            : '127.0.0.1';
        $trustedProxies = array_map(
            static fn(mixed $p): string => is_string($p) ? trim($p) : '',
            $this->config->getArray(ConfigKey::SECURITY_TRUSTED_PROXIES),
        );

        return $trustedProxies !== [] && in_array($remoteAddr, $trustedProxies, true);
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
                $parts = array_reverse(explode(',', $forwarded));
                foreach ($parts as $part) {
                    $candidate = trim($part);
                    if (filter_var($candidate, FILTER_VALIDATE_IP) !== false && !in_array($candidate, $trustedProxies, true)) {
                        return $candidate;
                    }
                }
            }
        }

        return filter_var($remoteAddr, FILTER_VALIDATE_IP) !== false ? $remoteAddr : '127.0.0.1';
    }

    private function isAuthRoute(ServerRequestInterface $request): bool
    {
        $match = $request->getAttribute('route_match');
        if ($match instanceof RouteMatch) {
            $routeName = $match->route->routeName;
            if (
                in_array($routeName, self::AUTH_ROUTE_NAMES, true)
                || (strtoupper($request->getMethod()) === 'POST' && preg_match('/\.(?:login(?:\.submit|\.action)?|register(?:\.submit)?|forgot|reset(?:\.request|\.confirm)?|verify)$/', $routeName) === 1)
            ) {
                return true;
            }
        }

        $trimmed = strtolower(trim($request->getUri()->getPath(), '/'));

        return preg_match(
            '#^(?:[a-z]{2}/)?(?:login|giris|register|kayit|logout|cikis|(?:admin|yonetim)/(?:sign-in/submit|oturum-ac/onay)|auth/(?:login(?:/submit)?|register(?:/submit)?|password-reset(?:/request|/confirm)?|verify-email|logout)|giris/onay|kayit/olustur|sifre-sifirla(?:/talep|/onay)?|eposta-dogrula)$#',
            $trimmed,
        ) === 1;
    }
}
