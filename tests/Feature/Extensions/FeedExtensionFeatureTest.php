<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Contracts\ConnectionInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\SeoInterface;
use App\Database\MigrationRunner;
use App\Database\SchemaBuilder;
use App\Entities\BaseEntity;
use App\Enums\HookName;
use App\Extensions\ExtensionManager;
use App\Hooks\HookContext;
use App\Http\Message\ServerRequest;
use App\Kernel\Application;
use App\Support\Seo;
use Extensions\Feed\Controllers\FeedAdminController;
use Extensions\Feed\Controllers\FeedController;
use Extensions\Feed\Controllers\OgImageController;
use Extensions\Feed\DTO\FeedItem;
use Extensions\Feed\Enums\FeedTable;
use Extensions\Feed\Listeners\FeedHeadLinkListener;
use Extensions\Feed\Listeners\FeedMetaBuildListener;
use Extensions\Feed\Repositories\FeedSettingRepository;
use Extensions\Feed\Services\FeedService;
use Extensions\Feed\Services\OgImageGenerator;
use PHPUnit\Framework\TestCase;

final class FeedExtensionFeatureTest extends TestCase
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
        $extManager->install('feed');
        $extManager->attach('feed');

        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        if ($hooks instanceof HookDispatcherInterface) {
            $hooks->addFilter(HookName::FEED_ITEMS, static function (mixed $payload): array {
                $data = is_array($payload) ? $payload : [];
                $data['items'] = [
                    new FeedItem('1', 'Sample Title', 'http://localhost/confessions/1', 'Sample Content ]]><script>evil()</script>', date(DATE_RFC2822)),
                ];

                return $data;
            });
        }
    }

    public function test_feed_extension_attached_and_tables_exist(): void
    {
        $schema = $this->app->container()->get(SchemaBuilder::class);
        self::assertInstanceOf(SchemaBuilder::class, $schema);
        self::assertTrue($schema->hasTable(FeedTable::SETTINGS));

        $settingRepo = $this->app->container()->get(FeedSettingRepository::class);
        self::assertInstanceOf(FeedSettingRepository::class, $settingRepo);

        $map = $settingRepo->getMap();
        self::assertArrayHasKey('rss_enabled', $map);
        self::assertSame('1', $map['rss_enabled']);
    }

    public function test_rss_feed_generation(): void
    {
        $feedService = $this->app->container()->get(FeedService::class);
        self::assertInstanceOf(FeedService::class, $feedService);

        $xml = $feedService->renderRss('en', true);
        self::assertStringContainsString('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        self::assertStringContainsString('<rss version="2.0"', $xml);
        self::assertStringContainsString('<channel>', $xml);
        self::assertStringContainsString('<title>', $xml);
        self::assertStringContainsString(']]]]><![CDATA[><script>evil()</script>', $xml);
        self::assertStringNotContainsString('Sample Content ]]><script>', $xml);

        $controller = $this->app->container()->get(FeedController::class);
        self::assertInstanceOf(FeedController::class, $controller);

        $request = new ServerRequest(method: 'GET', uri: '/en/feed.xml');
        $response = $controller->rss($request, ['locale' => 'en']);
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('application/rss+xml', $response->getHeaderLine('Content-Type'));
    }

    public function test_json_feed_generation(): void
    {
        $feedService = $this->app->container()->get(FeedService::class);
        self::assertInstanceOf(FeedService::class, $feedService);

        $json = $feedService->renderJson('en', true);
        self::assertJson($json);

        $decoded = json_decode($json, true);
        self::assertIsArray($decoded);
        self::assertSame('https://jsonfeed.org/version/1.1', $decoded['version']);
        self::assertArrayHasKey('items', $decoded);

        $controller = $this->app->container()->get(FeedController::class);
        self::assertInstanceOf(FeedController::class, $controller);

        $request = new ServerRequest(method: 'GET', uri: '/en/feed.json');
        $response = $controller->json($request, ['locale' => 'en']);
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('application/feed+json', $response->getHeaderLine('Content-Type'));
    }

    public function test_og_image_generator_and_controller(): void
    {
        $generator = $this->app->container()->get(OgImageGenerator::class);
        self::assertInstanceOf(OgImageGenerator::class, $generator);

        $result = $generator->generate('confession', '101', 'Test Confession Title', 'Excerpt description');
        self::assertSame('image/svg+xml', $result['mime']);
        $svgBytes = is_string($result['bytes'] ?? null) ? $result['bytes'] : '';
        self::assertStringContainsString('<svg', $svgBytes);
        self::assertStringContainsString('1200', $svgBytes);
        self::assertStringContainsString('630', $svgBytes);

        $controller = $this->app->container()->get(OgImageController::class);
        self::assertInstanceOf(OgImageController::class, $controller);

        $request = new ServerRequest(method: 'GET', uri: '/og-image/confession/101');
        $response = $controller->render($request, ['type' => 'confession', 'id' => '101']);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('image/svg+xml', $response->getHeaderLine('Content-Type'));
    }

    public function test_feed_head_link_listener(): void
    {
        $listener = $this->app->container()->get(FeedHeadLinkListener::class);
        self::assertInstanceOf(FeedHeadLinkListener::class, $listener);

        $filtered = $listener->filter('<title>Test</title>', HookContext::from(HookName::HEAD_END));
        self::assertIsString($filtered);
        self::assertStringContainsString('<link rel="alternate" type="application/rss+xml"', $filtered);
        self::assertStringContainsString('<link rel="alternate" type="application/feed+json"', $filtered);
    }

    public function test_feed_meta_build_listener(): void
    {
        $_SERVER['REQUEST_URI'] = '/en/confessions/my-sample-confession';

        $listener = $this->app->container()->get(FeedMetaBuildListener::class);
        self::assertInstanceOf(FeedMetaBuildListener::class, $listener);

        $seo = new Seo();
        $seo->setTitle('Sample');

        $result = $listener->filter($seo, HookContext::from(HookName::SEO_META_BUILD));
        self::assertInstanceOf(SeoInterface::class, $result);

        $rendered = $result->renderAll();
        self::assertStringContainsString('/og-image/confession/my-sample-confession', $rendered);
        self::assertStringContainsString('summary_large_image', $rendered);
    }

    public function test_feed_admin_controller_index_and_update(): void
    {
        $admin = $this->app->container()->get(FeedAdminController::class);
        self::assertInstanceOf(FeedAdminController::class, $admin);

        $indexRes = $admin->index();
        self::assertSame(200, $indexRes->getStatusCode());

        $updateReq = (new ServerRequest(method: 'POST', uri: '/en/admin/feed/update'))
            ->withHeader('Accept', 'text/html')
            ->withParsedBody([
                'rss_enabled' => '1',
                'json_feed_enabled' => '1',
                'og_image_enabled' => '1',
                'feed_limit' => '25',
                'feed_cache_ttl' => '600',
                'feed_title' => 'Updated Community Feed',
                'feed_description' => 'Updated Description',
            ]);

        $updateRes = $admin->update($updateReq);
        self::assertSame(302, $updateRes->getStatusCode());

        $settingRepo = $this->app->container()->get(FeedSettingRepository::class);
        self::assertInstanceOf(FeedSettingRepository::class, $settingRepo);
        $map = $settingRepo->getMap();
        self::assertSame('25', $map['feed_limit']);
        self::assertSame('Updated Community Feed', $map['feed_title']);
    }
}
