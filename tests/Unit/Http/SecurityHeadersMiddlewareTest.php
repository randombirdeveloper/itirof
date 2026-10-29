<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Config\ConfigRepository;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\HttpStatus;
use App\Http\Message\Response;
use App\Http\Message\ServerRequest;
use App\Middleware\SecurityHeadersMiddleware;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SecurityHeadersMiddlewareTest extends TestCase
{
    public function test_adds_standard_security_headers_and_etag(): void
    {
        $config = new ConfigRepository([
            ConfigKey::APP_ENV->value => Environment::LOCAL->value,
            ConfigKey::SECURITY_ALLOWED_HOSTS->value => ['localhost'],
        ]);
        $middleware = new SecurityHeadersMiddleware($config);
        $request = new ServerRequest('GET', 'http://localhost/test', ['Host' => 'localhost']);

        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(200, ['Content-Type' => 'text/html'], '<h1>Test Content</h1>');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        self::assertTrue($response->hasHeader('Content-Security-Policy'));
        self::assertTrue($response->hasHeader('ETag'));
        self::assertSame('DENY', $response->getHeaderLine('X-Frame-Options'));
        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('public, max-age=0, must-revalidate', $response->getHeaderLine('Cache-Control'));
    }

    public function test_returns_304_not_modified_when_if_none_match_matches(): void
    {
        $config = new ConfigRepository([
            ConfigKey::APP_ENV->value => Environment::LOCAL->value,
            ConfigKey::SECURITY_ALLOWED_HOSTS->value => ['localhost'],
        ]);
        $middleware = new SecurityHeadersMiddleware($config);
        $body = '<h1>Cached Content</h1>';
        $expectedEtag = 'W/"' . hash('xxh128', $body) . '"';

        $request = (new ServerRequest('GET', 'http://localhost/cached', ['Host' => 'localhost']))
            ->withHeader('If-None-Match', $expectedEtag);

        $handler = new class ($body) implements RequestHandlerInterface {
            public function __construct(private readonly string $content) {}
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(200, ['Content-Type' => 'text/html'], $this->content);
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame(HttpStatus::NOT_MODIFIED->value, $response->getStatusCode());
        self::assertSame($expectedEtag, $response->getHeaderLine('ETag'));
        self::assertSame('', (string) $response->getBody());
    }

    public function test_authenticated_or_cookie_responses_disable_cache_and_etag_304(): void
    {
        $config = new ConfigRepository([
            ConfigKey::APP_ENV->value => Environment::LOCAL->value,
            ConfigKey::SECURITY_ALLOWED_HOSTS->value => ['localhost'],
        ]);
        $middleware = new SecurityHeadersMiddleware($config);
        $request = (new ServerRequest('GET', 'http://localhost/profile', ['Host' => 'localhost']))
            ->withAttribute('user_id', 42);

        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(200, ['Set-Cookie' => 'session=xyz'], '<h1>Profile</h1>');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        self::assertSame('no-store, private', $response->getHeaderLine('Cache-Control'));
        self::assertFalse($response->hasHeader('ETag'));
    }
}
