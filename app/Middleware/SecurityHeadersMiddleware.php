<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Exceptions\SecurityException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::SECURITY_HEADERS, priority: 20, group: MiddlewareGroup::GLOBAL)]
final readonly class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->assertAllowedHost($request);

        $nonce = bin2hex(random_bytes(16));
        $requestWithNonce = $request->withAttribute('csp_nonce', $nonce);

        $response = $handler->handle($requestWithNonce);

        $csp = "default-src 'self'; script-src 'self' 'nonce-" . $nonce . "'; style-src 'self'; "
            . "img-src 'self' data:; font-src 'self'; connect-src 'self'; "
            . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'";

        $response = $response
            ->withHeader('Content-Security-Policy', $csp)
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->withHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->withHeader('X-Frame-Options', 'DENY');

        $isHttps = strtolower($request->getUri()->getScheme()) === 'https';
        if ($this->config->environment() === Environment::PRODUCTION || $isHttps) {
            $response = $response->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($requestWithNonce->getAttribute('user_id') !== null || $response->hasHeader('Set-Cookie')) {
            $response = $response->withHeader('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function assertAllowedHost(ServerRequestInterface $request): void
    {
        $rawHost = $request->getHeaderLine('Host');
        if ($rawHost === '') {
            $rawHost = $request->getUri()->getHost();
        }
        if ($rawHost === '') {
            return;
        }

        $stripped = (string) preg_replace('/:\d+$/', '', trim($rawHost));
        $host = strtolower(trim($stripped, '[]'));
        $allowedHosts = array_map(
            static fn(mixed $h): string => is_string($h) ? strtolower(trim($h)) : '',
            $this->config->getArray(ConfigKey::SECURITY_ALLOWED_HOSTS, ['localhost', '127.0.0.1']),
        );

        if ($allowedHosts !== [] && !in_array($host, $allowedHosts, true)) {
            throw new SecurityException(LangKey::ERROR_FORBIDDEN, HttpStatus::BAD_REQUEST, ['host' => $host]);
        }
    }
}
