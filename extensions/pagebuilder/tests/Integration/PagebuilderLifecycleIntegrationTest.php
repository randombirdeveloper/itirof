<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Tests\Integration;

use App\Config\FileConfig;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\TranslatorInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\ExtensionStatus;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\DatabaseException;
use App\Exceptions\ExtensionException;
use App\Extensions\ExtensionManager;
use App\Kernel\Application;
use Extensions\Pagebuilder\Entities\Layout;
use Extensions\Pagebuilder\Entities\LayoutVersion;
use Extensions\Pagebuilder\Enums\PagebuilderColumn;
use Extensions\Pagebuilder\Enums\PagebuilderLang;
use Extensions\Pagebuilder\Enums\PagebuilderPermission;
use Extensions\Pagebuilder\Repositories\LayoutRepository;
use Extensions\Pagebuilder\Repositories\LayoutVersionRepository;
use PHPUnit\Framework\TestCase;

final class PagebuilderLifecycleIntegrationTest extends TestCase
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

    public function test_pagebuilder_requires_menu_dependency_and_lifecycle_leaves_no_residue(): void
    {
        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);

        $permRepo = $this->app->container()->get(PermissionRepositoryInterface::class);
        self::assertInstanceOf(PermissionRepositoryInterface::class, $permRepo);

        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);

        try {
            $manager->install('pagebuilder');
            self::fail('Expected dependency failure when installing pagebuilder without menu');
        } catch (ExtensionException $e) {
            self::assertSame(LangKey::ERROR_EXTENSION_DEPENDENCY, $e->langKey);
        }

        $manager->install('menu');
        $installed = $manager->install('pagebuilder');
        self::assertSame(ExtensionStatus::INSTALLED, $installed->status());
        self::assertNotNull($permRepo->findByKey(PagebuilderPermission::VIEW->value));
        self::assertNotNull($permRepo->findByKey(PagebuilderPermission::EDIT->value));
        self::assertNotNull($permRepo->findByKey(PagebuilderPermission::PUBLISH->value));

        try {
            $manager->attach('pagebuilder');
            self::fail('Expected dependency failure when attaching pagebuilder before menu');
        } catch (ExtensionException $e) {
            self::assertSame(LangKey::ERROR_EXTENSION_DEPENDENCY, $e->langKey);
        }

        $manager->attach('menu');
        $attached = $manager->attach('pagebuilder');
        self::assertSame(ExtensionStatus::ATTACHED, $attached->status());

        foreach (PagebuilderLang::cases() as $langCase) {
            self::assertTrue($translator->has($langCase->value, Locale::EN), 'Missing EN key: ' . $langCase->value);
            self::assertTrue($translator->has($langCase->value, Locale::TR), 'Missing TR key: ' . $langCase->value);
        }

        try {
            $manager->detach('menu');
            self::fail('Expected dependent failure when detaching menu while pagebuilder is attached');
        } catch (ExtensionException $e) {
            self::assertSame(LangKey::ERROR_EXTENSION_DEPENDENCY, $e->langKey);
        }

        $detached = $manager->detach('pagebuilder');
        self::assertSame(ExtensionStatus::DETACHED, $detached->status());
        self::assertFalse($translator->has(PagebuilderLang::UI_TITLE->value, Locale::EN));

        $manager->uninstall('pagebuilder');
        self::assertNull($permRepo->findByKey(PagebuilderPermission::VIEW->value));
        self::assertNull($permRepo->findByKey(PagebuilderPermission::EDIT->value));
        self::assertNull($permRepo->findByKey(PagebuilderPermission::PUBLISH->value));

        $manager->detach('menu');
        $manager->uninstall('menu');
    }

    public function test_layout_and_version_repositories_crud_and_optimistic_lock(): void
    {
        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $manager->install('menu');
        $manager->attach('menu');
        $manager->install('pagebuilder');
        $manager->attach('pagebuilder');

        $layoutRepo = $this->app->container()->get(LayoutRepository::class);
        self::assertInstanceOf(LayoutRepository::class, $layoutRepo);
        $versionRepo = $this->app->container()->get(LayoutVersionRepository::class);
        self::assertInstanceOf(LayoutVersionRepository::class, $versionRepo);

        $layout = $layoutRepo->save(new Layout([
            PagebuilderColumn::SLOT->value => 'home.main',
            PagebuilderColumn::DRAFT_TREE->value => '[]',
        ]));
        $layoutId = $layout->id();
        self::assertNotNull($layoutId);
        self::assertSame(1, $layout->version());

        $staleCopy = $layoutRepo->findById($layoutId);
        self::assertNotNull($staleCopy);

        $layout->set(PagebuilderColumn::DRAFT_TREE, '[{"id":"n_000000000001","type":"section","props":{},"children":[]}]');
        $layoutRepo->save($layout);
        self::assertSame(2, $layout->version());

        try {
            $staleCopy->set(PagebuilderColumn::DRAFT_TREE, '[]');
            $layoutRepo->save($staleCopy);
            self::fail('Expected optimistic lock conflict on stale layout save');
        } catch (DatabaseException $e) {
            self::assertSame(HttpStatus::CONFLICT, $e->status);
            self::assertSame(LangKey::ERROR_OPTIMISTIC_LOCK, $e->langKey);
        }

        $verNo = $versionRepo->nextVersionNumber($layoutId);
        self::assertSame(1, $verNo);
        $version = $versionRepo->save(new LayoutVersion([
            PagebuilderColumn::LAYOUT_ID->value => $layoutId,
            PagebuilderColumn::VERSION_NO->value => $verNo,
            PagebuilderColumn::TREE->value => $layout->draftTree(),
            PagebuilderColumn::CREATED_BY->value => 1,
            PagebuilderColumn::NOTE->value => 'Initial release',
        ]));
        self::assertNotNull($version->id());
        self::assertSame(2, $versionRepo->nextVersionNumber($layoutId));

        $manager->detach('pagebuilder');
        $manager->uninstall('pagebuilder');
        $manager->detach('menu');
        $manager->uninstall('menu');
    }
}
