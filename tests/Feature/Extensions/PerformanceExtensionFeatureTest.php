<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Contracts\ConnectionInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\SessionInterface;
use App\Database\MigrationRunner;
use App\Database\SchemaBuilder;
use App\DTO\Admin\DashboardWidget;
use App\Entities\BaseEntity;
use App\Enums\HookName;
use App\Enums\HttpStatus;
use App\Enums\SessionKey;
use App\Extensions\ExtensionManager;
use App\Http\Message\Response;
use App\Http\Message\ServerRequest;
use App\Http\Message\Stream;
use App\Kernel\Application;
use Extensions\Performance\Controllers\PerformanceAdminController;
use Extensions\Performance\Controllers\WebVitalsActionController;
use Extensions\Performance\Entities\WebVitalsMetric;
use Extensions\Performance\Enums\PerformancePermission;
use Extensions\Performance\Enums\PerformanceTable;
use Extensions\Performance\Middleware\PageCacheMiddleware;
use Extensions\Performance\Repositories\PerformanceSettingRepository;
use Extensions\Performance\Repositories\WebVitalsMetricRepository;
use Extensions\Performance\Services\PageCacheService;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class PerformanceExtensionFeatureTest extends TestCase
{
    private Application $app;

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
        $extManager->install('performance');
        $extManager->attach('performance');
    }

    public function test_performance_extension_attached_and_tables_exist(): void
    {
        $schema = $this->app->container()->get(SchemaBuilder::class);
        self::assertInstanceOf(SchemaBuilder::class, $schema);
        self::assertTrue($schema->hasTable(PerformanceTable::SETTINGS));
        self::assertTrue($schema->hasTable(PerformanceTable::METRICS));
    }

    public function test_page_cache_serves_hit_and_replaces_placeholders(): void
    {
        $cacheService = $this->app->container()->get(PageCacheService::class);
        self::assertInstanceOf(PageCacheService::class, $cacheService);

        $request = new ServerRequest('GET', 'http://localhost/explore', ['Host' => 'localhost']);
        $request = $request->withAttribute('csp_nonce', 'test-nonce-1234');
        $key = $cacheService->resolveCacheKey($request);

        $session = $this->app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $session->set(SessionKey::CSRF_TOKEN, 'test-csrf-token-abc');
        $cacheService->store($key, '<html>Token:test-csrf-token-abc Nonce:test-nonce-1234 Content</html>', $session, 'test-nonce-1234');

        $middleware = $this->app->container()->get(PageCacheMiddleware::class);
        self::assertInstanceOf(PageCacheMiddleware::class, $middleware);

        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(HttpStatus::OK->value, ['Content-Type' => 'text/html'], new Stream('Fresh Content'));
            }
        };

        $response = $middleware->process($request, $handler);
        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        self::assertSame('HIT', $response->getHeaderLine('X-Page-Cache'));

        $body = (string) $response->getBody();
        self::assertStringContainsString('Nonce:test-nonce-1234', $body);
    }

    public function test_page_cache_purging_increments_version(): void
    {
        $cacheService = $this->app->container()->get(PageCacheService::class);
        self::assertInstanceOf(PageCacheService::class, $cacheService);

        $settingRepo = $this->app->container()->get(PerformanceSettingRepository::class);
        self::assertInstanceOf(PerformanceSettingRepository::class, $settingRepo);

        $before = $settingRepo->getMap();
        $vBefore = $settingRepo->num($before, 'cache_version', 1);

        $cacheService->purge();

        $after = $settingRepo->getMap();
        $vAfter = $settingRepo->num($after, 'cache_version', 1);

        self::assertGreaterThan($vBefore, $vAfter);
    }

    public function test_speculation_rules_listener_injects_script_tag(): void
    {
        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);

        $html = $hooks->filter(HookName::HEAD_END, '<meta charset="utf-8">', ['nonce' => 'sample-nonce']);
        self::assertIsString($html);
        self::assertStringContainsString('<script type="speculationrules"', $html);
        self::assertStringContainsString('sample-nonce', $html);
    }

    public function test_beacon_script_listener_injects_collector(): void
    {
        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);

        $html = $hooks->filter(HookName::BODY_END, '<div>Footer</div>', ['nonce' => 'nonce-xyz']);
        self::assertIsString($html);
        self::assertStringContainsString('WebVitalsCollector.js', $html);
        self::assertStringContainsString('nonce-xyz', $html);
    }

    public function test_web_vitals_action_endpoint_records_beacon(): void
    {
        $controller = $this->app->container()->get(WebVitalsActionController::class);
        self::assertInstanceOf(WebVitalsActionController::class, $controller);

        $payload = json_encode([
            'metric' => 'LCP',
            'value' => 1245.8,
            'rating' => 'good',
            'path' => '/stories',
        ], JSON_THROW_ON_ERROR);

        $request = new ServerRequest('POST', 'http://localhost/en/actions/web-vitals', [
            'Host' => 'localhost',
            'Content-Type' => 'application/json',
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X)',
        ], new Stream($payload));

        $response = $controller->record($request);
        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());

        $metricRepo = $this->app->container()->get(WebVitalsMetricRepository::class);
        self::assertInstanceOf(WebVitalsMetricRepository::class, $metricRepo);

        $recent = $metricRepo->recent(1);
        self::assertCount(1, $recent);
        $entry = $recent[0];
        self::assertInstanceOf(WebVitalsMetric::class, $entry);
        self::assertSame('LCP', $entry->metricName());
        self::assertSame('mobile', $entry->device());
    }

    public function test_admin_dashboard_widget_includes_cache_hit_ratio(): void
    {
        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);
        $widgets = $hooks->filter(HookName::ADMIN_DASHBOARD_WIDGETS, []);

        self::assertIsArray($widgets);
        $found = null;
        foreach ($widgets as $widget) {
            if ($widget instanceof DashboardWidget && $widget->key === 'performance_cache_ratio') {
                $found = $widget;
                break;
            }
        }

        self::assertNotNull($found);
        self::assertSame(PerformancePermission::VIEW->value, $found->permission);
    }

    public function test_admin_performance_controller_renders_view(): void
    {
        $controller = $this->app->container()->get(PerformanceAdminController::class);
        self::assertInstanceOf(PerformanceAdminController::class, $controller);

        $response = $controller->index();
        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        self::assertStringContainsString('<!DOCTYPE html>', (string) $response->getBody());
    }

    public function test_web_vitals_route_dispatches_through_kernel_without_csrf_requirement(): void
    {
        $payload = (string) json_encode([
            'metric' => 'FCP',
            'value' => 240.5,
            'rating' => 'good',
            'path' => '/en/write-confession',
        ], JSON_THROW_ON_ERROR);

        $request = new ServerRequest('POST', 'http://localhost/en/actions/web-vitals', [
            'Host' => 'localhost',
            'Content-Type' => 'application/json',
        ], new Stream($payload));

        $response = $this->app->handle($request);
        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        self::assertStringContainsString('record_metric', (string) $response->getBody());
    }

    public function test_page_cache_blocks_localized_admin_paths_and_varies_by_theme_cookies(): void
    {
        $cacheService = $this->app->container()->get(PageCacheService::class);
        self::assertInstanceOf(PageCacheService::class, $cacheService);

        $enAdmin = new ServerRequest('GET', 'http://localhost/en/admin/dashboard', ['Host' => 'localhost']);
        $trAdmin = new ServerRequest('GET', 'http://localhost/tr/yonetim/panel', ['Host' => 'localhost']);
        $trInstall = new ServerRequest('GET', 'http://localhost/tr/kurulum', ['Host' => 'localhost']);

        self::assertFalse($cacheService->shouldCache($enAdmin));
        self::assertFalse($cacheService->shouldCache($trAdmin));
        self::assertFalse($cacheService->shouldCache($trInstall));

        $darkReq = (new ServerRequest('GET', 'http://localhost/en/explore', ['Host' => 'localhost']))
            ->withCookieParams([\App\Enums\ThemeCookieKey::MODE->value => 'dark']);
        $lightReq = (new ServerRequest('GET', 'http://localhost/en/explore', ['Host' => 'localhost']))
            ->withCookieParams([\App\Enums\ThemeCookieKey::MODE->value => 'light']);

        self::assertNotSame($cacheService->resolveCacheKey($darkReq), $cacheService->resolveCacheKey($lightReq));

        $evil1 = (new ServerRequest('GET', 'http://localhost/en/explore', ['Host' => 'localhost']))
            ->withCookieParams([\App\Enums\ThemeCookieKey::MODE->value => 'random-buster-1']);
        $evil2 = (new ServerRequest('GET', 'http://localhost/en/explore', ['Host' => 'localhost']))
            ->withCookieParams([\App\Enums\ThemeCookieKey::MODE->value => 'random-buster-2']);
        self::assertSame($cacheService->resolveCacheKey($evil1), $cacheService->resolveCacheKey($evil2));

        $hostA = new ServerRequest('GET', 'http://ege.localhost/en/explore', ['Host' => 'ege.localhost']);
        $hostB = new ServerRequest('GET', 'http://itu.localhost/en/explore', ['Host' => 'itu.localhost']);
        self::assertNotSame($cacheService->resolveCacheKey($hostA), $cacheService->resolveCacheKey($hostB));

        $session = $this->app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $session->set(SessionKey::FLASH_MESSAGE, 'Saved');
        self::assertFalse($cacheService->shouldCache($hostA, $session));
        $session->remove(SessionKey::FLASH_MESSAGE);
        self::assertTrue($cacheService->shouldCache($hostA, $session));

        $specService = $this->app->container()->get(\Extensions\Performance\Services\SpeculationRulesService::class);
        self::assertInstanceOf(\Extensions\Performance\Services\SpeculationRulesService::class, $specService);
        $specScript = $specService->renderScript('nonce-1');
        self::assertStringContainsString('/*admin*', $specScript);
        self::assertStringContainsString('/*yonetim*', $specScript);
        self::assertStringContainsString('/*kurulum*', $specScript);

        $controller = $this->app->container()->get(WebVitalsActionController::class);
        self::assertInstanceOf(WebVitalsActionController::class, $controller);
        $badReq = new ServerRequest('POST', 'http://localhost/en/actions/web-vitals', [
            'Host' => 'localhost',
            'Content-Type' => 'application/json',
        ], new Stream('{"metric":"LCP","value":"100","unknown_evil_field":"1"}'));

        $this->expectException(\App\Exceptions\ValidationException::class);
        $controller->record($badReq);
    }
}
