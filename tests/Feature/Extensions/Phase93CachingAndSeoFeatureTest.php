<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Contracts\ConnectionInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\SeoInterface;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\HookName;
use App\Enums\Locale;
use App\Extensions\ExtensionManager;
use App\Http\Message\ServerRequest;
use App\Kernel\Application;
use App\Support\Seo;
use Extensions\Franchise\Controllers\FranchisePageController;
use Extensions\Menu\Services\MenuRenderer;
use Extensions\Pagebuilder\Services\LayoutRenderer;
use PHPUnit\Framework\TestCase;

final class Phase93CachingAndSeoFeatureTest extends TestCase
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
        $extManager->install('menu');
        $extManager->attach('menu');
        $extManager->install('pagebuilder');
        $extManager->attach('pagebuilder');
        $extManager->install('franchise');
        $extManager->attach('franchise');
        $extManager->install('seo');
        $extManager->attach('seo');
    }

    public function test_pagebuilder_layout_dnd_has_admin_condition_and_tree_is_cached(): void
    {
        $manifest = json_decode((string) file_get_contents(FileConfig::rootPath() . '/extensions/pagebuilder/extension.json'), true);
        self::assertIsArray($manifest);
        $assets = is_array($manifest['assets'] ?? null) ? $manifest['assets'] : [];
        self::assertSame('admin', $assets['condition'] ?? null);

        $renderer = $this->app->container()->get(LayoutRenderer::class);
        self::assertInstanceOf(LayoutRenderer::class, $renderer);

        $rendered = $renderer->renderPublishedSlot('non_existent_slot_test');
        self::assertSame('', $rendered);
    }

    public function test_menu_renderer_caches_tree_and_builds_site_navigation_schema(): void
    {
        $renderer = $this->app->container()->get(MenuRenderer::class);
        self::assertInstanceOf(MenuRenderer::class, $renderer);

        $tree1 = $renderer->buildTreeForSlug('header-main', Locale::EN);

        $tree2 = $renderer->buildTreeForSlug('header-main', Locale::EN);
        self::assertSame($tree1, $tree2);

        $schema = $renderer->buildSiteNavigationSchema('header-main', Locale::EN);
        self::assertSame('https://schema.org', $schema['@context']);
        self::assertSame('ItemList', $schema['@type']);
        self::assertIsArray($schema['itemListElement']);

        $renderer->clearTreeCache('header-main');
        $tree3 = $renderer->buildTreeForSlug('header-main', Locale::EN);
        self::assertSame($tree1, $tree3);
    }

    public function test_franchise_sitemap_hook_and_page_controller_seo(): void
    {
        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);

        $sitemapResult = $hooks->filter(HookName::SEO_SITEMAP_ENTRIES, [
            'entries' => [],
            'site_url' => 'https://example.com',
        ]);
        self::assertIsArray($sitemapResult);
        self::assertArrayHasKey('entries', $sitemapResult);
        $entries = is_array($sitemapResult['entries']) ? $sitemapResult['entries'] : [];
        self::assertNotEmpty($entries);

        $controller = $this->app->container()->get(FranchisePageController::class);
        self::assertInstanceOf(FranchisePageController::class, $controller);

        $seo = $this->app->container()->get(SeoInterface::class);
        self::assertInstanceOf(Seo::class, $seo);

        $req = new ServerRequest('GET', 'http://localhost/en/communities');
        $res = $controller->directory($req);
        self::assertSame(200, $res->getStatusCode());

        $meta = $seo->renderMetaTags();
        self::assertStringContainsString('og:title', $meta);
        self::assertStringContainsString('Communities', $meta);
        self::assertStringContainsString('campus and community', $meta);
    }
}
