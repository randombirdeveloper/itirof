<?php

declare(strict_types=1);

namespace Extensions\Confession\Tests\Integration;

use App\Config\FileConfig;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Database\SchemaBuilder;
use App\Entities\BaseEntity;
use App\Enums\Locale;
use App\Extensions\ExtensionManager;
use App\Kernel\Application;
use Extensions\Confession\Enums\ConfessionTable;
use Extensions\Confession\Enums\FaqGroup;
use Extensions\Confession\Enums\PopularPeriod;
use Extensions\Confession\Repositories\AuthorRoleRepository;
use Extensions\Confession\Repositories\CategoryRepository;
use Extensions\Confession\Repositories\CommentRepository;
use Extensions\Confession\Repositories\ConfessionRepository;
use Extensions\Confession\Repositories\FaqRepository;
use Extensions\Confession\Repositories\KvkkMatrixRepository;
use Extensions\Confession\Repositories\SettingRepository;
use Extensions\Confession\Repositories\TagRepository;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use PHPUnit\Framework\TestCase;

final class ConfessionLifecycleAndSchemaTest extends TestCase
{
    private Application $app;
    private ConnectionManager $connection;
    private SchemaBuilder $schema;
    private ExtensionManager $manager;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        $this->connection = $conn;
        BaseEntity::setConnection($this->connection);

        $schema = $this->app->container()->get(SchemaBuilder::class);
        self::assertInstanceOf(SchemaBuilder::class, $schema);
        $this->schema = $schema;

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
        try {
            $this->manager->detach('confession');
        } catch (\Throwable) {
        }
        try {
            $this->manager->uninstall('confession');
        } catch (\Throwable) {
        }
        $this->manager->detach('pagebuilder');
        $this->manager->uninstall('pagebuilder');
        $this->manager->detach('menu');
        $this->manager->uninstall('menu');
    }

    public function test_install_creates_all_16_tables_and_seeder_populates_localized_domain_data_without_n_plus_1(): void
    {
        $this->manager->install('confession');
        $this->manager->attach('confession');

        foreach (ConfessionTable::cases() as $table) {
            self::assertTrue($this->schema->hasTable($table), 'Missing table: ' . $table->value);
        }

        $seeder = $this->app->container()->get(ConfessionDatabaseSeeder::class);
        self::assertInstanceOf(ConfessionDatabaseSeeder::class, $seeder);
        $seeder->run();
        $seeder->run();

        $settings = $this->app->container()->get(SettingRepository::class);
        $categories = $this->app->container()->get(CategoryRepository::class);
        $roles = $this->app->container()->get(AuthorRoleRepository::class);
        $tags = $this->app->container()->get(TagRepository::class);
        $confessions = $this->app->container()->get(ConfessionRepository::class);
        $comments = $this->app->container()->get(CommentRepository::class);
        $faqs = $this->app->container()->get(FaqRepository::class);
        $kvkk = $this->app->container()->get(KvkkMatrixRepository::class);

        self::assertInstanceOf(SettingRepository::class, $settings);
        self::assertInstanceOf(CategoryRepository::class, $categories);
        self::assertInstanceOf(AuthorRoleRepository::class, $roles);
        self::assertInstanceOf(TagRepository::class, $tags);
        self::assertInstanceOf(ConfessionRepository::class, $confessions);
        self::assertInstanceOf(CommentRepository::class, $comments);
        self::assertInstanceOf(FaqRepository::class, $faqs);
        self::assertInstanceOf(KvkkMatrixRepository::class, $kvkk);

        $trSettings = $settings->findAllMap(Locale::TR);
        $enSettings = $settings->findAllMap(Locale::EN);
        self::assertSame('itirof', $trSettings['site.brand_name'] ?? null);
        self::assertSame('itirof', $enSettings['site.brand_name'] ?? null);

        $activeCats = $categories->findActiveOrderedWithTranslations();
        self::assertCount(5, $activeCats);
        $firstCat = $activeCats->first();
        self::assertInstanceOf(\Extensions\Confession\Entities\Category::class, $firstCat);
        self::assertSame('Aşk & İlişkiler', $categories->resolveName($firstCat, Locale::TR));
        self::assertSame('Love & Relationships', $categories->resolveName($firstCat, Locale::EN));
        self::assertSame('fa-solid fa-heart', $firstCat->iconClass());

        $categories->save($firstCat->set(\Extensions\Confession\Enums\ConfessionColumn::ICON_CLASS, 'heart'));
        $seeder->run();
        $reloadedCat = $categories->findBySlug('ask-iliskiler');
        self::assertNotNull($reloadedCat);
        self::assertSame('fa-solid fa-heart', $reloadedCat->iconClass());

        $allRoles = $roles->findAllOrderedWithTranslations();
        self::assertCount(5, $allRoles);

        $trendingTags = $tags->findTrending(6);
        self::assertCount(6, $trendingTags);

        $this->connection->resetQueryCount();
        $feed = $confessions->findPublishedFeed(null, 10, 1);
        $feedQueries = $this->connection->queryCount();
        self::assertSame(5, $feed['total']);
        self::assertLessThanOrEqual(6, $feedQueries);

        $stories = $confessions->findActiveStories(5);
        self::assertCount(5, $stories);

        $popularToday = $confessions->findPopularByPeriod(PopularPeriod::TODAY, 5);
        self::assertGreaterThanOrEqual(2, $popularToday->count());

        $detail = $confessions->findBySlug('itiraf-2418-dahiliye-vizitinde-nadir-sendrom');
        self::assertInstanceOf(\Extensions\Confession\Entities\Confession::class, $detail);
        self::assertSame('#2418', $detail->serialCode());

        $thread = $comments->findPublishedForConfession($detail->id() ?? 0);
        self::assertCount(3, $thread);

        $homeFaqs = $faqs->findByGroupWithTranslations(FaqGroup::HOME);
        self::assertCount(3, $homeFaqs);

        $matrixRows = $kvkk->findActiveOrderedWithTranslations();
        self::assertCount(3, $matrixRows);

        $this->manager->detach('confession');
        $this->manager->uninstall('confession');

        foreach (ConfessionTable::cases() as $table) {
            self::assertFalse($this->schema->hasTable($table), 'Table not dropped on uninstall: ' . $table->value);
        }
    }
}
