<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Tests\Feature;

use App\Config\FileConfig;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\HookName;
use App\Enums\Locale;
use App\Enums\LogChannel;
use App\Extensions\ExtensionManager;
use App\Extensions\ThemeManager;
use App\Kernel\Application;
use Extensions\Pagebuilder\Services\LayoutRenderer;
use Extensions\Pagebuilder\Services\LayoutService;
use PHPUnit\Framework\TestCase;

final class LayoutRenderFeatureTest extends TestCase
{
    private Application $app;
    private ConnectionManager $connection;
    private ExtensionManager $manager;
    private string $alphaTarget = '';
    private string $betaTarget = '';

    protected function setUp(): void
    {
        $fc = new FileConfig();
        $fixturesRoot = $fc->path(FileConfig::TESTS, 'Fixtures/themes');
        $this->alphaTarget = $fc->path(FileConfig::THEMES, 'alpha');
        $this->betaTarget = $fc->path(FileConfig::THEMES, 'beta');
        $this->copyDirectory($fixturesRoot . '/alpha', $this->alphaTarget);
        $this->copyDirectory($fixturesRoot . '/beta', $this->betaTarget);

        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        $this->connection = $conn;
        BaseEntity::setConnection($this->connection);

        $runner = $this->app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $coreMigrations = FileConfig::resolve(FileConfig::MIGRATIONS);
        if ($this->connection->driver() !== 'sqlite') {
            $runner->rollback($coreMigrations);
        }
        $runner->migrate($coreMigrations);

        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $this->manager = $manager;
        $this->manager->install('menu');
        $this->manager->attach('menu');
        $this->manager->install('pagebuilder');
        $this->manager->attach('pagebuilder');
    }

    protected function tearDown(): void
    {
        $this->manager->detach('pagebuilder');
        $this->manager->uninstall('pagebuilder');
        $this->manager->detach('menu');
        $this->manager->uninstall('menu');
        $this->removeDirectory($this->alphaTarget);
        $this->removeDirectory($this->betaTarget);
    }

    public function test_slot_hook_escapes_xss_payload_and_respects_cold_and_cached_query_budgets(): void
    {
        $service = $this->app->container()->get(LayoutService::class);
        self::assertInstanceOf(LayoutService::class, $service);

        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);

        $layout = $service->createSlot('home.main', 1, '127.0.0.1');
        $layoutId = $layout->id();
        self::assertNotNull($layoutId);

        $tree = [
            [
                'id' => 'n_100000000001',
                'type' => 'section',
                'props' => ['tag' => 'section'],
                'children' => [
                    [
                        'id' => 'n_100000000002',
                        'type' => 'card',
                        'props' => [
                            'title' => [
                                'en' => 'Safe Title <script>alert("xss")</script>',
                                'tr' => 'Guvenli Baslik <script>alert("xss")</script>',
                            ],
                        ],
                        'children' => [
                            [
                                'id' => 'n_100000000003',
                                'type' => 'text',
                                'props' => [
                                    'body' => [
                                        'en' => 'Body copy <img src=x onerror=alert(1)>',
                                        'tr' => 'Govde metni',
                                    ],
                                ],
                                'children' => [],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $service->saveDraft($layoutId, $tree, 1, 1, '127.0.0.1');
        $service->publish($layoutId, 'Initial publish', 1, '127.0.0.1');

        $this->connection->resetQueryCount();
        $coldHtml = $hooks->render(HookName::LAYOUT_SLOT, ['slot' => 'home.main']);
        $coldQueries = $this->connection->queryCount();

        self::assertLessThanOrEqual(2, $coldQueries);
        self::assertStringContainsString('<section class="pb-section">', $coldHtml);
        self::assertStringContainsString('<article class="theme-card">', $coldHtml);
        self::assertStringNotContainsString('<script>alert("xss")</script>', $coldHtml);
        self::assertStringContainsString('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $coldHtml);
        self::assertStringNotContainsString('<img src=x onerror=alert(1)>', $coldHtml);

        $this->connection->resetQueryCount();
        $cachedHtml = $hooks->render(HookName::LAYOUT_SLOT, ['slot' => 'home.main']);
        $cachedQueries = $this->connection->queryCount();

        self::assertSame(0, $cachedQueries);
        self::assertSame($coldHtml, $cachedHtml);
    }

    public function test_theme_switch_skips_missing_component_logs_once_and_rerenders_active_theme(): void
    {
        $themes = $this->app->container()->get(ThemeManager::class);
        self::assertInstanceOf(ThemeManager::class, $themes);

        $service = $this->app->container()->get(LayoutService::class);
        self::assertInstanceOf(LayoutService::class, $service);

        $renderer = $this->app->container()->get(LayoutRenderer::class);
        self::assertInstanceOf(LayoutRenderer::class, $renderer);

        $loggerFactory = $this->app->container()->get(LoggerFactoryInterface::class);
        self::assertInstanceOf(LoggerFactoryInterface::class, $loggerFactory);

        $themes->activate('alpha');

        $layout = $service->createSlot('promo.banner', 1, '127.0.0.1');
        $layoutId = $layout->id();
        self::assertNotNull($layoutId);

        $alphaTree = [
            [
                'id' => 'n_a00000000001',
                'type' => 'section',
                'props' => ['tag' => 'aside'],
                'children' => [
                    [
                        'id' => 'n_a00000000002',
                        'type' => 'alpha_cta',
                        'props' => [
                            'caption' => ['en' => 'Join Alpha', 'tr' => 'Alphaya Katil'],
                            'url' => '/join',
                        ],
                        'children' => [],
                    ],
                    [
                        'id' => 'n_a00000000003',
                        'type' => 'alpha_cta',
                        'props' => [
                            'caption' => ['en' => 'Second Alpha', 'tr' => 'Ikinci Alpha'],
                            'url' => '/second',
                        ],
                        'children' => [],
                    ],
                ],
            ],
        ];

        $service->saveDraft($layoutId, $alphaTree, 1, 1, '127.0.0.1');
        $service->publish($layoutId, 'Alpha release', 1, '127.0.0.1');

        $alphaHtml = $renderer->renderPublishedSlot('promo.banner', Locale::EN);
        self::assertStringContainsString('Join Alpha', $alphaHtml);
        self::assertStringContainsString('class="alpha-cta"', $alphaHtml);

        $themes->activate('beta');

        $betaHtml = $renderer->renderPublishedSlot('promo.banner', Locale::EN);
        self::assertStringContainsString('<aside class="pb-section"></aside>', $betaHtml);
        self::assertStringNotContainsString('Join Alpha', $betaHtml);

        $extLogger = $loggerFactory->channel(LogChannel::EXTENSION);
        self::assertInstanceOf(\App\Logging\Logger::class, $extLogger);
        $records = $extLogger->records();
        $missingWarnings = array_values(array_filter(
            $records,
            static fn(mixed $r): bool => is_array($r)
                && ($r['message'] ?? '') === \Extensions\Pagebuilder\Enums\PagebuilderLang::LOG_MISSING_COMPONENT->value
                && is_array($r['context'] ?? null)
                && ($r['context']['component'] ?? '') === 'alpha_cta',
        ));
        self::assertCount(1, $missingWarnings);
    }

    public function test_component_data_filter_receives_slot_context_and_enriches_template_data(): void
    {
        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);

        $receivedContext = null;
        $hooks->addFilter(\Extensions\Pagebuilder\Enums\PagebuilderHook::COMPONENT_DATA->value, static function (mixed $value, \App\Hooks\HookContext $context) use (&$receivedContext): array {
            $receivedContext = $context->all();
            $data = is_array($value) ? $value : [];
            $data['injected'] = 'ok';

            return $data;
        });

        $service = $this->app->container()->get(LayoutService::class);
        self::assertInstanceOf(LayoutService::class, $service);
        $layout = $service->createSlot('detail.main', 1, '127.0.0.1');
        $layoutId = $layout->id();
        self::assertNotNull($layoutId);

        $tree = [[
            'id' => 'n_c00000000001',
            'type' => 'card',
            'props' => ['title' => ['en' => 'Detail', 'tr' => 'Detay']],
            'children' => [],
        ]];
        $service->saveDraft($layoutId, $tree, 1, 1, '127.0.0.1');
        $service->publish($layoutId, 'Publish detail', 1, '127.0.0.1');

        $html = $hooks->render(HookName::LAYOUT_SLOT, ['slot' => 'detail.main', 'slug' => 'itiraf-8492']);
        self::assertStringContainsString('Detail', $html);
        self::assertIsArray($receivedContext);
        self::assertSame('card', $receivedContext['component'] ?? null);
        self::assertIsArray($receivedContext['slot_context'] ?? null);
        self::assertSame('itiraf-8492', $receivedContext['slot_context']['slug'] ?? null);
    }

    private function copyDirectory(string $source, string $destination): void
    {
        if (!is_dir($destination)) {
            mkdir($destination, 0o755, true);
        }
        $entries = scandir($source);
        if (!is_array($entries)) {
            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $srcPath = $source . '/' . $entry;
            $dstPath = $destination . '/' . $entry;
            if (is_dir($srcPath)) {
                $this->copyDirectory($srcPath, $dstPath);
            } elseif (is_file($srcPath)) {
                copy($srcPath, $dstPath);
            }
        }
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $entries = scandir($dir);
        if (!is_array($entries)) {
            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } elseif (is_file($path)) {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
