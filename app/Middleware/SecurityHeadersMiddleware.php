<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::SECURITY_HEADERS, priority: 20, group: MiddlewareGroup::GLOBAL)]
final readonly class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $nonce = bin2hex(random_bytes(16));
        $requestWithNonce = $request->withAttribute('csp_nonce', $nonce);

        $response = $handler->handle($requestWithNonce);

        $csp = "default-src 'self'; script-src 'self' 'nonce-" . $nonce . "'; style-src 'self'; "
            . "img-src 'self' data:; font-src 'self'; connect-src 'self'; "
            . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'";

        $response = $response
            ->withHeader('Content-Security-Policy', $csp)
            ->withHeader('Strict-Transport-Security', 'max-age=63072000; includeSubDomains; preload')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->withHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->withHeader('X-Frame-Options', 'DENY');

        if ($requestWithNonce->getAttribute('user_id') !== null || $response->hasHeader('Set-Cookie')) {
            $response = $response->withHeader('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
