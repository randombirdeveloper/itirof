<?php

declare(strict_types=1);

namespace Extensions\Menu\Tests\Feature;

use App\Config\FileConfig;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\ViewRendererInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\Locale;
use App\Enums\RouteName;
use App\Extensions\ExtensionManager;
use App\Kernel\Application;
use Extensions\Menu\Enums\MenuOrientation;
use Extensions\Menu\Enums\MenuTargetType;
use Extensions\Menu\MenuProvider;
use Extensions\Menu\Services\MenuOptionsSource;
use Extensions\Menu\Services\MenuRenderer;
use Extensions\Menu\Services\MenuTreeService;
use PHPUnit\Framework\TestCase;

final class MenuRenderFeatureTest extends TestCase
{
    private Application $app;
    private ConnectionManager $connection;

    protected function setUp(): void
    {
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
        $manager->install('menu');
        $manager->attach('menu');
    }

    public function test_menu_renderer_outputs_localized_labels_escapes_xss_adds_noopener_and_fits_three_query_budget(): void
    {
        $service = $this->app->container()->get(MenuTreeService::class);
        self::assertInstanceOf(MenuTreeService::class, $service);

        $renderer = $this->app->container()->get(MenuRenderer::class);
        self::assertInstanceOf(MenuRenderer::class, $renderer);

        $registry = $this->app->container()->get(ThemeComponentRegistryInterface::class);
        self::assertInstanceOf(ThemeComponentRegistryInterface::class, $registry);

        $menu = $service->createMenu('main-nav');
        $menuId = $menu->id() ?? 0;

        $aboutItem = $service->createItem(
            $menuId,
            null,
            MenuTargetType::ROUTE,
            RouteName::ABOUT->value,
            [
                Locale::EN->value => 'About <script>alert(1)</script>',
                Locale::TR->value => 'Hakkimizda <b>Bold</b>',
            ],
        );

        $service->createItem(
            $menuId,
            $aboutItem->id(),
            MenuTargetType::EXTERNAL,
            'https://example.com/docs',
            [
                Locale::EN->value => 'Docs',
            ],
        );

        self::assertNotNull($registry->find(MenuProvider::COMPONENT_NAME));
        self::assertSame(['main-nav' => 'main-nav'], $registry->optionsFor(MenuOptionsSource::SOURCE_KEY));

        $this->connection->resetQueryCount();
        $enHtml = $renderer->render('main-nav', MenuOrientation::HORIZONTAL, Locale::EN);
        self::assertSame(3, $this->connection->queryCount());

        self::assertStringContainsString('href="/en/about"', $enHtml);
        self::assertStringContainsString('About &lt;script&gt;alert(1)&lt;/script&gt;', $enHtml);
        self::assertStringNotContainsString('<script>alert(1)</script>', $enHtml);
        self::assertStringContainsString('href="https://example.com/docs" rel="noopener noreferrer"', $enHtml);
        self::assertStringContainsString('menu-orientation-horizontal', $enHtml);

        $trHtml = $renderer->render('main-nav', MenuOrientation::VERTICAL, Locale::TR);
        self::assertStringContainsString('href="/tr/hakkimizda"', $trHtml);
        self::assertStringContainsString('Hakkimizda &lt;b&gt;Bold&lt;/b&gt;', $trHtml);
        self::assertStringContainsString('>Docs</a>', $trHtml);
        self::assertStringContainsString('menu-orientation-vertical', $trHtml);

        $view = $this->app->container()->get(ViewRendererInterface::class);
        self::assertInstanceOf(ViewRendererInterface::class, $view);
        $componentHtml = $view->render(MenuRenderer::VIEW_TEMPLATE, [
            'props' => [
                'menu' => 'main-nav',
                'orientation' => MenuOrientation::VERTICAL->value,
            ],
        ]);
        self::assertStringContainsString('menu-orientation-vertical', $componentHtml);
        self::assertStringContainsString('href="https://example.com/docs" rel="noopener noreferrer"', $componentHtml);
    }
}
