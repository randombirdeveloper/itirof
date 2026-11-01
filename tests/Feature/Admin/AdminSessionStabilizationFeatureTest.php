<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Config\FileConfig;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\SessionInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Database\SeederRunner;
use App\Entities\BaseEntity;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;

final class AdminSessionStabilizationFeatureTest extends TestCase
{
    private Application $app;
    private HttpKernelInterface $kernel;
    private SessionInterface $session;
    private CsrfGuardInterface $csrf;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        BaseEntity::setConnection($conn);

        $runner = $this->app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $coreMigrations = FileConfig::resolve(FileConfig::MIGRATIONS);
        if ($conn->driver() !== 'sqlite') {
            $runner->rollback($coreMigrations);
        }
        $runner->migrate($coreMigrations);

        $seeder = $this->app->container()->get(SeederRunner::class);
        self::assertInstanceOf(SeederRunner::class, $seeder);
        $seeder->run();

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);
        $this->kernel = $kernel;

        $session = $this->app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $this->session = $session;

        $csrf = $this->app->container()->get(CsrfGuardInterface::class);
        self::assertInstanceOf(CsrfGuardInterface::class, $csrf);
        $this->csrf = $csrf;
    }

    public function test_admin_session_ping_and_sliding_cookie_refresh(): void
    {
        $this->session->start();

        $unauthPing = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/tr/yonetim/oturum/ping'), ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']))
                ->withCookieParams(['sid' => $this->session->id()]),
        );
        self::assertSame(HttpStatus::UNAUTHORIZED->value, $unauthPing->getStatusCode());

        $loginReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/tr/yonetim/oturum-ac/onay'), ['Accept' => 'text/html']))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody(['email' => 'admin', 'password' => 'admin']);
        $loginResp = $this->kernel->handle($loginReq);
        self::assertSame(HttpStatus::FOUND->value, $loginResp->getStatusCode());

        $cookieHeader = $loginResp->getHeaderLine('Set-Cookie');
        self::assertNotEmpty($cookieHeader);
        preg_match('/(?:^|;)\s*sid=([^;]+)/', $cookieHeader, $matches);
        $activeSid = $matches[1] ?? $this->session->id();

        $authPing = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/tr/yonetim/oturum/ping'), ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']))
                ->withCookieParams(['sid' => $activeSid]),
        );
        self::assertSame(HttpStatus::OK->value, $authPing->getStatusCode());
        $body = json_decode((string) $authPing->getBody(), true);
        self::assertIsArray($body);
        self::assertSame('ok', $body['status']);
        self::assertGreaterThan(0, $body['remaining_seconds']);
        self::assertNotEmpty($body['csrf_token']);
    }
}
