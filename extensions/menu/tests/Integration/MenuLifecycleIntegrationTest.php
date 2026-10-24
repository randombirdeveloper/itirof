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
use Extensions\Menu\Enums\MenuColumn;
use Extensions\Menu\Enums\MenuLang;
use Extensions\Menu\Enums\MenuPermission;
use Extensions\Menu\Enums\MenuTable;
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
}
