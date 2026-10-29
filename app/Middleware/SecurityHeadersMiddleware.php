<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\CspNonceInterface;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Exceptions\SecurityException;
use App\Http\Message\Response;
use App\Security\CspNonce;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::SECURITY_HEADERS, priority: 20, group: MiddlewareGroup::GLOBAL)]
final readonly class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ConfigInterface $config = new ConfigRepository(),
        private CspNonceInterface $cspNonce = new CspNonce(),
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->assertAllowedHost($request);

        if ($this->isFromTrustedProxy($request) && strtolower(trim($request->getHeaderLine('X-Forwarded-Proto'))) === 'https') {
            $request = $request->withUri($request->getUri()->withScheme('https'), true);
        }

        $attr = $request->getAttribute('csp_nonce');
        if (is_string($attr) && $attr !== '') {
            $this->cspNonce->set($attr);
            $nonce = $attr;
        } else {
            $nonce = $this->cspNonce->get();
        }
        $requestWithNonce = $request->withAttribute('csp_nonce', $nonce);

        $response = $handler->handle($requestWithNonce);

        $csp = "default-src 'self'; script-src 'self' 'nonce-" . $nonce . "'; style-src 'self'; "
            . "img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; "
            . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'";

        $response = $response
            ->withHeader('Content-Security-Policy', $csp)
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->withHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->withHeader('Cross-Origin-Resource-Policy', 'same-origin')
            ->withHeader('X-Frame-Options', 'DENY');

        $isHttps = strtolower($request->getUri()->getScheme()) === 'https';
        if ($this->config->environment() === Environment::PRODUCTION || $isHttps) {
            $response = $response->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $isAuthOrCookie = $requestWithNonce->getAttribute('user_id') !== null || $response->hasHeader('Set-Cookie');
        if ($isAuthOrCookie) {
            $response = $response->withHeader('Cache-Control', 'no-store, private');
        } elseif ($request->getMethod() === 'GET' && $response->getStatusCode() === HttpStatus::OK->value) {
            $bodyContent = (string) $response->getBody();
            if ($response->getBody()->isSeekable()) {
                $response->getBody()->rewind();
            }
            $etag = 'W/"' . hash('xxh128', $bodyContent) . '"';
            $response = $response->withHeader('ETag', $etag);
            if (!$response->hasHeader('Cache-Control')) {
                $response = $response->withHeader('Cache-Control', 'public, max-age=0, must-revalidate');
            }
            $ifNoneMatch = trim($request->getHeaderLine('If-None-Match'));
            if ($ifNoneMatch !== '' && ($ifNoneMatch === $etag || $ifNoneMatch === '*')) {
                return new Response(
                    HttpStatus::NOT_MODIFIED->value,
                    [
                        'ETag' => $etag,
                        'Cache-Control' => 'public, max-age=0, must-revalidate',
                        'Content-Security-Policy' => $csp,
                        'X-Content-Type-Options' => 'nosniff',
                        'Referrer-Policy' => 'strict-origin-when-cross-origin',
                    ],
                );
            }
        }

        return $response;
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
        $configured = array_merge(
            $this->config->getArray(ConfigKey::SECURITY_ALLOWED_HOSTS, ['localhost', '127.0.0.1']),
            $this->config->getArray(ConfigKey::TRUSTED_HOSTS, []),
        );
        $allowedHosts = array_filter(array_map(
            static fn(mixed $h): string => is_string($h) ? strtolower(trim($h)) : '',
            $configured,
        ));

        if ($allowedHosts !== [] && !$this->isHostAllowed($host, $allowedHosts)) {
            throw new SecurityException(LangKey::ERROR_FORBIDDEN, HttpStatus::BAD_REQUEST, ['host' => $host]);
        }
    }

    private function isHostAllowed(string $host, array $allowedHosts): bool
    {
        if (in_array($host, $allowedHosts, true)) {
            return true;
        }
        if (in_array('localhost', $allowedHosts, true) && str_ends_with($host, '.localhost')) {
            return true;
        }
        foreach ($allowedHosts as $pattern) {
            if (is_string($pattern) && str_starts_with($pattern, '*.')) {
                $suffix = substr($pattern, 1);
                if ($suffix !== '.' && str_ends_with($host, $suffix) && $host !== substr($pattern, 2)) {
                    return true;
                }
            }
        }

        return false;
    }
}
