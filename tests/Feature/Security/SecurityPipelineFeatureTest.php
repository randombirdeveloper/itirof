<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Contracts\ConfigInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\SessionInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\ConfigKey;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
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

    public function test_auth_controller_register_login_and_logout_routes(): void
    {
        $app = new Application();
        $app->boot();

        $conn = $app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        BaseEntity::setConnection($conn);

        $runner = $app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        if ($conn->driver() !== 'sqlite') {
            $runner->rollback();
        }
        $runner->migrate();

        $session = $app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $session->start();

        $csrf = $app->container()->get(CsrfGuardInterface::class);
        self::assertInstanceOf(CsrfGuardInterface::class, $csrf);
        $token = $csrf->token();
        $cookie = ['sid' => $session->id()];

        $registerReq = new ServerRequest(
            'POST',
            new Uri('http://localhost/en/register'),
            ['X-CSRF-Token' => $token],
            null,
            ['REMOTE_ADDR' => '127.0.0.1'],
            $cookie,
            [],
            [],
            [
                'email' => 'route-auth@example.com',
                'password' => 'StrongPass#1234',
                'name' => 'Route Auth',
            ],
        );
        $registerRes = $app->handle($registerReq);
        self::assertSame(HttpStatus::CREATED->value, $registerRes->getStatusCode());

        $users = $app->container()->get(UserRepositoryInterface::class);
        self::assertInstanceOf(UserRepositoryInterface::class, $users);
        $user = $users->findByEmail('route-auth@example.com');
        self::assertNotNull($user);
        $user->update([UserColumn::STATUS->value => UserStatus::ACTIVE]);

        $loginReq = new ServerRequest(
            'POST',
            new Uri('http://localhost/en/login'),
            ['X-CSRF-Token' => $csrf->token()],
            null,
            ['REMOTE_ADDR' => '127.0.0.1'],
            ['sid' => $session->id()],
            [],
            [],
            [
                'email' => 'route-auth@example.com',
                'password' => 'StrongPass#1234',
            ],
        );
        $loginRes = $app->handle($loginReq);
        self::assertSame(HttpStatus::OK->value, $loginRes->getStatusCode());

        $logoutReq = new ServerRequest(
            'POST',
            new Uri('http://localhost/en/logout'),
            ['X-CSRF-Token' => $csrf->token()],
            null,
            ['REMOTE_ADDR' => '127.0.0.1'],
            ['sid' => $session->id()],
        );
        $logoutRes = $app->handle($logoutReq);
        self::assertSame(HttpStatus::OK->value, $logoutRes->getStatusCode());
        $logoutPayload = json_decode((string) $logoutRes->getBody(), true);
        self::assertIsArray($logoutPayload);
        self::assertSame(LangKey::AUTH_LOGOUT_DONE->value, $logoutPayload['messageKey'] ?? null);
    }
}
