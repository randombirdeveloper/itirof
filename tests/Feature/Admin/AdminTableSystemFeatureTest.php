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

final class AdminTableSystemFeatureTest extends TestCase
{
    private Application $app;
    private HttpKernelInterface $kernel;
    private SessionInterface $session;
    private CsrfGuardInterface $csrf;
    private string $activeSid = '';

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

        $this->session->start();
        $loginReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/tr/yonetim/oturum-ac/onay'), ['Accept' => 'text/html']))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody(['email' => 'admin', 'password' => 'admin']);
        $loginResp = $this->kernel->handle($loginReq);
        self::assertSame(HttpStatus::FOUND->value, $loginResp->getStatusCode());
        $cookieHeader = $loginResp->getHeaderLine('Set-Cookie');
        preg_match('/(?:^|;)\s*sid=([^;]+)/', $cookieHeader, $matches);
        $this->activeSid = $matches[1] ?? $this->session->id();
    }

    public function test_core_admin_pages_render_admin_table_system_with_card_mode_and_bulk_bar(): void
    {
        $pages = [
            '/en/admin/users' => 'users',
            '/en/admin/roles' => 'roles',
            '/en/admin/audit-logs' => 'audit_logs',
            '/en/admin/extensions' => 'extensions',
            '/en/admin/themes' => 'themes',
            '/en/admin/dashboard' => 'dashboard_audits',
        ];

        foreach ($pages as $url => $scope) {
            $req = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $url), ['Accept' => 'text/html']))
                ->withCookieParams(['sid' => $this->activeSid]);
            $resp = $this->kernel->handle($req);
            self::assertSame(HttpStatus::OK->value, $resp->getStatusCode(), "Failed loading page: {$url}");
            $html = (string) $resp->getBody();

            self::assertStringContainsString('data-module="AdminTableSystem"', $html, "Missing AdminTableSystem module on {$url}");
            self::assertStringContainsString('data-admin-table-system="' . $scope . '"', $html, "Missing scope {$scope} on {$url}");
            self::assertStringContainsString('data-view-mode="table"', $html, "Missing view mode on {$url}");
            self::assertStringContainsString('data-table-search="true"', $html, "Missing search input on {$url}");
            self::assertStringContainsString('data-table-sort="true"', $html, "Missing sort select on {$url}");
            self::assertStringContainsString('data-view-mode-btn="table"', $html, "Missing table view btn on {$url}");
            self::assertStringContainsString('data-view-mode-btn="cards"', $html, "Missing cards view btn on {$url}");
            self::assertStringContainsString('data-admin-bulk-bar', $html, "Missing bulk bar on {$url}");
            self::assertStringContainsString('class="admin-table-view', $html, "Missing table view on {$url}");
            self::assertStringContainsString('class="admin-cards-view', $html, "Missing cards view on {$url}");
        }
    }

    public function test_users_page_has_synchronized_row_and_card_data_attributes(): void
    {
        $req = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/users'), ['Accept' => 'text/html']))
            ->withCookieParams(['sid' => $this->activeSid]);
        $resp = $this->kernel->handle($req);
        self::assertSame(HttpStatus::OK->value, $resp->getStatusCode());
        $html = (string) $resp->getBody();

        self::assertStringContainsString('data-table-item="', $html);
        self::assertStringContainsString('data-user-row="', $html);
        self::assertStringContainsString('data-item-select="', $html);
        self::assertStringContainsString('data-sort-key="id"', $html);
        self::assertStringContainsString('data-sort-key="name"', $html);
        self::assertStringContainsString('data-sort-key="email"', $html);
        self::assertStringContainsString('data-bulk-selected-count', $html);
    }
}
