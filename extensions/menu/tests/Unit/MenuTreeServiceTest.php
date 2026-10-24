<?php

declare(strict_types=1);

namespace Extensions\Menu\Tests\Unit;

use App\Config\FileConfig;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\Locale;
use App\Exceptions\ValidationException;
use App\Extensions\ExtensionManager;
use App\Kernel\Application;
use Extensions\Menu\Entities\MenuItem;
use Extensions\Menu\Enums\MenuLang;
use Extensions\Menu\Enums\MenuMoveDirection;
use Extensions\Menu\Enums\MenuTargetType;
use Extensions\Menu\Repositories\MenuItemRepository;
use Extensions\Menu\Repositories\MenuItemTranslationRepository;
use Extensions\Menu\Services\MenuTreeService;
use PHPUnit\Framework\TestCase;

final class MenuTreeServiceTest extends TestCase
{
    private Application $app;
    private MenuTreeService $service;
    private MenuItemRepository $items;
    private MenuItemTranslationRepository $translations;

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

        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $manager->install('menu');
        $manager->attach('menu');

        $service = $this->app->container()->get(MenuTreeService::class);
        self::assertInstanceOf(MenuTreeService::class, $service);
        $this->service = $service;

        $items = $this->app->container()->get(MenuItemRepository::class);
        self::assertInstanceOf(MenuItemRepository::class, $items);
        $this->items = $items;

        $translations = $this->app->container()->get(MenuItemTranslationRepository::class);
        self::assertInstanceOf(MenuItemTranslationRepository::class, $translations);
        $this->translations = $translations;
    }

    public function test_create_and_rename_menu_enforces_slug_format_and_uniqueness(): void
    {
        $menu = $this->service->createMenu('primary-nav');
        self::assertSame('primary-nav', $menu->slug());

        $menuId = $menu->id();
        self::assertNotNull($menuId);
        $renamed = $this->service->renameMenu($menuId, 'header-nav');
        self::assertSame('header-nav', $renamed->slug());

        try {
            $this->service->createMenu('Invalid Slug!');
            self::fail('Expected invalid slug exception');
        } catch (ValidationException $e) {
            self::assertSame(MenuLang::ERROR_INVALID_SLUG->value, $e->errors['slug'] ?? null);
        }

        try {
            $this->service->createMenu('header-nav');
            self::fail('Expected duplicate slug exception');
        } catch (ValidationException $e) {
            self::assertSame(MenuLang::ERROR_DUPLICATE_SLUG->value, $e->errors['slug'] ?? null);
        }
    }

    public function test_cycle_prevention_and_depth_limit_five_on_create_and_move(): void
    {
        $menu = $this->service->createMenu('deep-nav');
        $menuId = $menu->id() ?? 0;

        $d1 = $this->service->createItem($menuId, null, MenuTargetType::PATH, '/d1', [Locale::EN->value => 'D1']);
        $d2 = $this->service->createItem($menuId, $d1->id(), MenuTargetType::PATH, '/d2', [Locale::EN->value => 'D2']);
        $d3 = $this->service->createItem($menuId, $d2->id(), MenuTargetType::PATH, '/d3', [Locale::EN->value => 'D3']);
        $d4 = $this->service->createItem($menuId, $d3->id(), MenuTargetType::PATH, '/d4', [Locale::EN->value => 'D4']);
        $d5 = $this->service->createItem($menuId, $d4->id(), MenuTargetType::PATH, '/d5', [Locale::EN->value => 'D5']);

        try {
            $this->service->createItem($menuId, $d5->id(), MenuTargetType::PATH, '/d6', [Locale::EN->value => 'D6']);
            self::fail('Expected max depth exception on createItem at depth 6');
        } catch (ValidationException $e) {
            self::assertSame(MenuLang::ERROR_MAX_DEPTH->value, $e->errors['parent_id'] ?? null);
        }

        try {
            $this->service->moveItem($menuId, $d1->id() ?? 0, $d3->id(), 0);
            self::fail('Expected cycle detection exception');
        } catch (ValidationException $e) {
            self::assertSame(MenuLang::ERROR_CYCLE_DETECTED->value, $e->errors['parent_id'] ?? null);
        }

        $branchRoot = $this->service->createItem($menuId, null, MenuTargetType::PATH, '/b1', [Locale::EN->value => 'B1']);
        $this->service->createItem($menuId, $branchRoot->id(), MenuTargetType::PATH, '/b2', [Locale::EN->value => 'B2']);

        try {
            $this->service->moveItem($menuId, $branchRoot->id() ?? 0, $d4->id(), 0);
            self::fail('Expected max depth exception when moving 2-level subtree under depth 4');
        } catch (ValidationException $e) {
            self::assertSame(MenuLang::ERROR_MAX_DEPTH->value, $e->errors['parent_id'] ?? null);
        }
    }

    public function test_directional_moves_up_down_in_out_and_subtree_deletion(): void
    {
        $menu = $this->service->createMenu('order-nav');
        $menuId = $menu->id() ?? 0;

        $a = $this->service->createItem($menuId, null, MenuTargetType::PATH, '/a', [Locale::EN->value => 'A']);
        $b = $this->service->createItem($menuId, null, MenuTargetType::PATH, '/b', [Locale::EN->value => 'B']);
        $c = $this->service->createItem($menuId, null, MenuTargetType::PATH, '/c', [Locale::EN->value => 'C']);

        $aId = $a->id() ?? 0;
        $bId = $b->id() ?? 0;
        $cId = $c->id() ?? 0;

        $this->service->moveDirection($menuId, $bId, MenuMoveDirection::UP);
        self::assertSame(0, $this->requireItem($bId)->position());
        self::assertSame(1, $this->requireItem($aId)->position());

        $this->service->moveDirection($menuId, $bId, MenuMoveDirection::DOWN);
        self::assertSame(0, $this->requireItem($aId)->position());
        self::assertSame(1, $this->requireItem($bId)->position());

        $this->service->moveDirection($menuId, $bId, MenuMoveDirection::IN);
        self::assertSame($aId, $this->requireItem($bId)->parentId());
        self::assertSame(0, $this->requireItem($bId)->position());
        self::assertSame(1, $this->requireItem($cId)->position());

        $this->service->moveDirection($menuId, $bId, MenuMoveDirection::OUT);
        self::assertNull($this->requireItem($bId)->parentId());
        self::assertSame(1, $this->requireItem($bId)->position());
        self::assertSame(2, $this->requireItem($cId)->position());

        $this->service->moveDirection($menuId, $bId, MenuMoveDirection::IN);
        $this->service->deleteSubtree($menuId, $aId);

        self::assertNull($this->items->findById($aId));
        self::assertNull($this->items->findById($bId));
        self::assertSame(0, $this->translations->findByItemId($aId)->count());
        self::assertSame(0, $this->translations->findByItemId($bId)->count());

        $remaining = $this->items->findByMenuId($menuId);
        self::assertSame(1, $remaining->count());
        $first = $remaining->first();
        self::assertInstanceOf(MenuItem::class, $first);
        self::assertSame($cId, $first->id());
        self::assertSame(0, $first->position());
    }

    private function requireItem(int $id): MenuItem
    {
        $item = $this->items->findById($id);
        self::assertNotNull($item);

        return $item;
    }
}
