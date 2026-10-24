<?php

declare(strict_types=1);

namespace Extensions\Menu\Tests\Integration;

use App\Config\FileConfig;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\TranslatorInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Database\QueryBuilder;
use App\Entities\BaseEntity;
use App\Enums\ExtensionStatus;
use App\Enums\Locale;
use App\Extensions\ExtensionManager;
use App\Kernel\Application;
use Extensions\Menu\Entities\Menu;
use Extensions\Menu\Entities\MenuItem;
use Extensions\Menu\Entities\MenuItemTranslation;
use Extensions\Menu\Enums\MenuColumn;
use Extensions\Menu\Enums\MenuLang;
use Extensions\Menu\Enums\MenuPermission;
use Extensions\Menu\Enums\MenuRelation;
use Extensions\Menu\Enums\MenuTable;
use Extensions\Menu\Enums\MenuTargetType;
use Extensions\Menu\Repositories\MenuItemRepository;
use Extensions\Menu\Repositories\MenuItemTranslationRepository;
use Extensions\Menu\Repositories\MenuRepository;
use PHPUnit\Framework\TestCase;

final class MenuLifecycleIntegrationTest extends TestCase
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
    }

    public function test_menu_migration_up_and_down_and_install_attach_detach_uninstall_leave_no_residue(): void
    {
        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);

        $permRepo = $this->app->container()->get(PermissionRepositoryInterface::class);
        self::assertInstanceOf(PermissionRepositoryInterface::class, $permRepo);

        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);

        $installed = $manager->install('menu');
        self::assertSame(ExtensionStatus::INSTALLED, $installed->status());
        self::assertNotNull($permRepo->findByKey(MenuPermission::VIEW->value));
        self::assertNotNull($permRepo->findByKey(MenuPermission::MANAGE->value));

        $menusQuery = new QueryBuilder($this->connection, MenuTable::MENUS);
        $menuId = $menusQuery->insert([
            MenuColumn::SLUG->value => 'header-nav',
        ]);
        self::assertGreaterThan(0, $menuId);

        $itemsQuery = new QueryBuilder($this->connection, MenuTable::MENU_ITEMS);
        $itemId = $itemsQuery->insert([
            MenuColumn::MENU_ID->value => $menuId,
            MenuColumn::PARENT_ID->value => null,
            MenuColumn::POSITION->value => 0,
            MenuColumn::TARGET_TYPE->value => 'path',
            MenuColumn::TARGET_VALUE->value => '/about',
        ]);
        self::assertGreaterThan(0, $itemId);

        $transQuery = new QueryBuilder($this->connection, MenuTable::MENU_ITEM_TRANSLATIONS);
        $transId = $transQuery->insert([
            MenuColumn::ITEM_ID->value => $itemId,
            MenuColumn::LOCALE->value => Locale::EN->value,
            MenuColumn::LABEL->value => 'About Us',
        ]);
        self::assertGreaterThan(0, $transId);

        $attached = $manager->attach('menu');
        self::assertSame(ExtensionStatus::ATTACHED, $attached->status());

        foreach (MenuLang::cases() as $langCase) {
            self::assertTrue($translator->has($langCase->value, Locale::EN), 'Missing EN key: ' . $langCase->value);
            self::assertTrue($translator->has($langCase->value, Locale::TR), 'Missing TR key: ' . $langCase->value);
        }

        $detached = $manager->detach('menu');
        self::assertSame(ExtensionStatus::DETACHED, $detached->status());
        self::assertFalse($translator->has(MenuLang::UI_TITLE->value, Locale::EN));

        $manager->uninstall('menu');
        self::assertNull($permRepo->findByKey(MenuPermission::VIEW->value));
        self::assertNull($permRepo->findByKey(MenuPermission::MANAGE->value));
    }

    public function test_menu_repositories_crud_and_eager_load_executes_in_three_queries(): void
    {
        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $manager->install('menu');
        $manager->attach('menu');

        $menuRepo = $this->app->container()->get(MenuRepository::class);
        self::assertInstanceOf(MenuRepository::class, $menuRepo);
        $itemRepo = $this->app->container()->get(MenuItemRepository::class);
        self::assertInstanceOf(MenuItemRepository::class, $itemRepo);
        $transRepo = $this->app->container()->get(MenuItemTranslationRepository::class);
        self::assertInstanceOf(MenuItemTranslationRepository::class, $transRepo);

        $menu = $menuRepo->save(new Menu([MenuColumn::SLUG->value => 'main-nav']));
        $menuId = $menu->id();
        self::assertNotNull($menuId);

        $firstItem = $itemRepo->save(new MenuItem([
            MenuColumn::MENU_ID->value => $menuId,
            MenuColumn::PARENT_ID->value => null,
            MenuColumn::POSITION->value => 0,
            MenuColumn::TARGET_TYPE->value => MenuTargetType::PATH,
            MenuColumn::TARGET_VALUE->value => '/home',
        ]));
        $secondItem = $itemRepo->save(new MenuItem([
            MenuColumn::MENU_ID->value => $menuId,
            MenuColumn::PARENT_ID->value => $firstItem->id(),
            MenuColumn::POSITION->value => 0,
            MenuColumn::TARGET_TYPE->value => MenuTargetType::EXTERNAL,
            MenuColumn::TARGET_VALUE->value => 'https://example.com',
        ]));

        self::assertNotNull($firstItem->id());
        self::assertNotNull($secondItem->id());

        $transRepo->upsert($firstItem->id(), Locale::EN, 'Home');
        $transRepo->upsert($firstItem->id(), Locale::TR, 'Anasayfa');
        $transRepo->upsert($secondItem->id(), Locale::EN, 'External');
        $transRepo->upsert($secondItem->id(), Locale::TR, 'Harici');

        $this->connection->resetQueryCount();

        $loadedMenu = $menuRepo->findBySlug('main-nav');
        self::assertNotNull($loadedMenu);
        $loadedMenuId = $loadedMenu->id();
        self::assertNotNull($loadedMenuId);

        $items = $itemRepo->findByMenuIdWithTranslations($loadedMenuId);
        self::assertSame(2, $items->count());

        $labels = [];
        foreach ($items as $item) {
            self::assertInstanceOf(MenuItem::class, $item);
            $translations = $item->relation(MenuRelation::TRANSLATIONS);
            self::assertIsIterable($translations);
            foreach ($translations as $tr) {
                self::assertInstanceOf(MenuItemTranslation::class, $tr);
                $labels[$tr->localeCode()][] = $tr->label();
            }
        }

        self::assertSame(3, $this->connection->queryCount());
        self::assertSame(['Home', 'External'], $labels[Locale::EN->value]);
        self::assertSame(['Anasayfa', 'Harici'], $labels[Locale::TR->value]);

        $manager->detach('menu');
        $manager->uninstall('menu');
    }
}
