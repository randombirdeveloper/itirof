<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Contracts\ConnectionInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\SeoInterface;
use App\Database\MigrationRunner;
use App\Database\SchemaBuilder;
use App\DTO\Admin\DashboardWidget;
use App\Entities\BaseEntity;
use App\Enums\HookName;
use App\Enums\HttpStatus;
use App\Extensions\ExtensionManager;
use App\Http\Message\ServerRequest;
use App\Kernel\Application;
use Extensions\Seo\Controllers\SeoAdminController;
use Extensions\Seo\Entities\SeoMetaRule;
use Extensions\Seo\Entities\SeoRedirect;
use Extensions\Seo\Enums\SeoColumn;
use Extensions\Seo\Enums\SeoPermission;
use Extensions\Seo\Enums\SeoTable;
use Extensions\Seo\Repositories\SeoMetaRuleRepository;
use Extensions\Seo\Repositories\SeoRedirectRepository;
use PHPUnit\Framework\TestCase;

final class SeoExtensionFeatureTest extends TestCase
{
    private Application $app;
    private HttpKernelInterface $kernel;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionInterface::class);
        self::assertInstanceOf(ConnectionInterface::class, $conn);
        BaseEntity::setConnection($conn);

        $runner = $this->app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $runner->migrate(FileConfig::resolve(FileConfig::MIGRATIONS));

        $extManager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $extManager);
        $extManager->install('seo');
        $extManager->attach('seo');

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);
        $this->kernel = $kernel;
    }

    public function test_seo_extension_attached_and_tables_exist(): void
    {
        $schema = $this->app->container()->get(SchemaBuilder::class);
        self::assertInstanceOf(SchemaBuilder::class, $schema);
        self::assertTrue($schema->hasTable(SeoTable::SETTINGS));
        self::assertTrue($schema->hasTable(SeoTable::META_RULES));
        self::assertTrue($schema->hasTable(SeoTable::REDIRECTS));
    }

    public function test_sitemap_xml_endpoint_returns_valid_xml(): void
    {
        $request = new ServerRequest('GET', 'http://localhost/sitemap.xml', ['Host' => 'localhost']);
        $response = $this->kernel->handle($request);

        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        self::assertStringContainsString('application/xml', $response->getHeaderLine('Content-Type'));
        $body = (string) $response->getBody();
        self::assertStringContainsString('<?xml version="1.0" encoding="UTF-8"?>', $body);
        self::assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $body);
        self::assertStringContainsString('<loc>', $body);
    }

    public function test_robots_txt_endpoint_returns_plain_text_with_sitemap(): void
    {
        $request = new ServerRequest('GET', 'http://localhost/robots.txt', ['Host' => 'localhost']);
        $response = $this->kernel->handle($request);

        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        self::assertStringContainsString('text/plain', $response->getHeaderLine('Content-Type'));
        $body = (string) $response->getBody();
        self::assertStringContainsString('User-agent:', $body);
        self::assertStringContainsString('Sitemap:', $body);
    }

    public function test_redirect_listener_issues_301_and_increments_hits(): void
    {
        $repo = $this->app->container()->get(SeoRedirectRepository::class);
        self::assertInstanceOf(SeoRedirectRepository::class, $repo);
        $redirect = new SeoRedirect([
            SeoColumn::SOURCE_PATH->value => '/test-legacy-url',
            SeoColumn::TARGET_URL->value => '/test-target-destination',
            SeoColumn::STATUS_CODE->value => 301,
            SeoColumn::IS_ACTIVE->value => true,
        ]);
        $saved = $redirect->save();

        try {
            $request = new ServerRequest('GET', 'http://localhost/test-legacy-url', ['Host' => 'localhost']);
            $response = $this->kernel->handle($request);

            self::assertSame(301, $response->getStatusCode());
            self::assertSame('/test-target-destination', $response->getHeaderLine('Location'));

            $reloaded = $repo->findActiveRedirect('/test-legacy-url');
            self::assertInstanceOf(SeoRedirect::class, $reloaded);
            self::assertGreaterThanOrEqual(1, $reloaded->hitCount());
        } finally {
            $saved->delete();
        }
    }

    public function test_meta_build_listener_applies_pattern_override(): void
    {
        $repo = $this->app->container()->get(SeoMetaRuleRepository::class);
        self::assertInstanceOf(SeoMetaRuleRepository::class, $repo);
        $rule = new SeoMetaRule([
            SeoColumn::PATH_PATTERN->value => '/stories/*',
            SeoColumn::TITLE->value => 'Custom Stories Meta Title',
            SeoColumn::DESCRIPTION->value => 'Custom Stories Meta Description',
            SeoColumn::KEYWORDS->value => 'stories, community',
            SeoColumn::ROBOTS->value => 'index, follow',
            SeoColumn::IS_ACTIVE->value => true,
        ]);
        $saved = $rule->save();

        try {
            $_SERVER['REQUEST_URI'] = '/stories/top-campus-picks';
            $seo = $this->app->container()->get(SeoInterface::class);
            self::assertInstanceOf(SeoInterface::class, $seo);
            $hooks = $this->app->container()->get(HookDispatcherInterface::class);
            self::assertInstanceOf(HookDispatcherInterface::class, $hooks);
            $filtered = $hooks->filter(HookName::SEO_META_BUILD, $seo);

            self::assertInstanceOf(SeoInterface::class, $filtered);
            $rendered = $filtered->renderAll();
            self::assertStringContainsString('Custom Stories Meta Title', $rendered);
            self::assertStringContainsString('Custom Stories Meta Description', $rendered);
            self::assertStringContainsString('index, follow', $rendered);
        } finally {
            $saved->delete();
            unset($_SERVER['REQUEST_URI']);
        }
    }

    public function test_admin_dashboard_widget_includes_seo_kpis(): void
    {
        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);
        $widgets = $hooks->filter(HookName::ADMIN_DASHBOARD_WIDGETS, []);

        self::assertIsArray($widgets);
        $seoWidget = null;
        foreach ($widgets as $widget) {
            if ($widget instanceof DashboardWidget && $widget->key === 'seo_rules') {
                $seoWidget = $widget;
                break;
            }
        }

        self::assertNotNull($seoWidget);
        self::assertSame(SeoPermission::VIEW->value, $seoWidget->permission);
    }

    public function test_admin_seo_controller_renders_view(): void
    {
        $controller = $this->app->container()->get(SeoAdminController::class);
        self::assertInstanceOf(SeoAdminController::class, $controller);
        $response = $controller->index();

        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        self::assertStringContainsString('<!DOCTYPE html>', (string) $response->getBody());
    }

    public function test_redirect_blocks_dangerous_schemes_and_self_loops(): void
    {
        $service = $this->app->container()->get(\Extensions\Seo\Services\SitemapService::class);
        self::assertInstanceOf(\Extensions\Seo\Services\SitemapService::class, $service);

        self::assertNull($service->storeRedirect(new \Extensions\Seo\DTO\Request\StoreSeoRedirectRequest(
            source_path: '/bad-scheme',
            target_url: 'javascript:alert(1)',
            status_code: 301,
        )));

        self::assertNull($service->storeRedirect(new \Extensions\Seo\DTO\Request\StoreSeoRedirectRequest(
            source_path: '/self-loop',
            target_url: '/self-loop',
            status_code: 301,
        )));

        $redirect = (new SeoRedirect([
            SeoColumn::SOURCE_PATH->value => '/legacy-xss',
            SeoColumn::TARGET_URL->value => 'javascript:alert(1)',
            SeoColumn::STATUS_CODE->value => 301,
            SeoColumn::IS_ACTIVE->value => true,
        ]))->save();

        try {
            $request = new ServerRequest('GET', 'http://localhost/legacy-xss', ['Host' => 'localhost']);
            $response = $this->kernel->handle($request);
            self::assertNotSame(301, $response->getStatusCode());
            self::assertSame('', $response->getHeaderLine('Location'));
        } finally {
            $redirect->delete();
        }
    }
}
