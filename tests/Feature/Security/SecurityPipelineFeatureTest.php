<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Contracts\ConfigInterface;
use App\Enums\ConfigKey;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;

final class SecurityPipelineFeatureTest extends TestCase
{
    public function test_security_headers_csp_nonce_and_session_cookie_are_emitted_on_responses(): void
    {
        $app = new Application();
        $app->boot();

        $response = $app->handle(new ServerRequest('GET', new Uri('http://localhost/en/home')));
        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());

        self::assertStringContainsString("default-src 'self'", $response->getHeaderLine('Content-Security-Policy'));
        self::assertStringContainsString("'nonce-", $response->getHeaderLine('Content-Security-Policy'));
        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('DENY', $response->getHeaderLine('X-Frame-Options'));
        self::assertSame('same-origin', $response->getHeaderLine('Cross-Origin-Opener-Policy'));
        self::assertFalse($response->hasHeader('Strict-Transport-Security'));
        self::assertSame('no-store, private', $response->getHeaderLine('Cache-Control'));
        self::assertTrue($response->hasHeader('Set-Cookie'));
        self::assertTrue($response->hasHeader('X-RateLimit-Limit'));

        $httpsResponse = $app->handle(new ServerRequest('GET', new Uri('https://localhost/en/home')));
        self::assertSame('max-age=31536000; includeSubDomains', $httpsResponse->getHeaderLine('Strict-Transport-Security'));

        $disallowedHost = $app->handle(new ServerRequest('GET', new Uri('http://evil.example.com/en/home')));
        self::assertSame(HttpStatus::BAD_REQUEST->value, $disallowedHost->getStatusCode());
    }

    public function test_csrf_middleware_rejects_post_without_token_and_rate_limit_middleware_returns_429_with_retry_after(): void
    {
        $app = new Application();
        $app->boot();

        $config = $app->container()->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $config->set(ConfigKey::SECURITY_RATE_LIMIT, 2);

        $postWithoutCsrf = new ServerRequest('POST', new Uri('http://localhost/en/home'));
        $csrfResponse = $app->handle($postWithoutCsrf);
        self::assertSame(HttpStatus::FORBIDDEN->value, $csrfResponse->getStatusCode());
        $body = json_decode((string) $csrfResponse->getBody(), true);
        self::assertIsArray($body);
        self::assertSame(LangKey::ERROR_CSRF_INVALID->value, $body['error']);

        $app->handle(new ServerRequest('GET', new Uri('http://localhost/health')));
        $app->handle(new ServerRequest('GET', new Uri('http://localhost/health')));
        $rateLimited = $app->handle(new ServerRequest('GET', new Uri('http://localhost/health')));

        self::assertSame(HttpStatus::TOO_MANY_REQUESTS->value, $rateLimited->getStatusCode());
        self::assertSame('60', $rateLimited->getHeaderLine('Retry-After'));
    }

    public function test_rate_limit_middleware_honors_trusted_proxy_and_applies_stricter_auth_bucket(): void
    {
        $app = new Application();
        $app->boot();

        $config = $app->container()->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $config->set(ConfigKey::SECURITY_TRUSTED_PROXIES, ['10.0.0.1']);
        $config->set(ConfigKey::SECURITY_AUTH_RATE_LIMIT, 1);

        $firstAuth = new ServerRequest(
            'POST',
            new Uri('http://localhost/en/login'),
            ['X-Forwarded-For' => '198.51.100.25'],
            null,
            ['REMOTE_ADDR' => '10.0.0.1'],
        );
        $firstResponse = $app->handle($firstAuth);
        self::assertNotSame(HttpStatus::TOO_MANY_REQUESTS->value, $firstResponse->getStatusCode());


        $secondAuthSameClient = new ServerRequest(
            'POST',
            new Uri('http://localhost/en/login'),
            ['X-Forwarded-For' => '198.51.100.25'],
            null,
            ['REMOTE_ADDR' => '10.0.0.1'],
        );
        $secondResponse = $app->handle($secondAuthSameClient);
        self::assertSame(HttpStatus::TOO_MANY_REQUESTS->value, $secondResponse->getStatusCode());

        $otherClient = new ServerRequest(
            'POST',
            new Uri('http://localhost/en/login'),
            ['X-Forwarded-For' => '198.51.100.99'],
            null,
            ['REMOTE_ADDR' => '10.0.0.1'],
        );
        $otherResponse = $app->handle($otherClient);
        self::assertNotSame(HttpStatus::TOO_MANY_REQUESTS->value, $otherResponse->getStatusCode());
    }
}
