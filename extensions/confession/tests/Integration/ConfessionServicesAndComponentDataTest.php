<?php

declare(strict_types=1);

namespace Extensions\Confession\Tests\Integration;

use App\Config\FileConfig;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\Locale;
use App\Extensions\ExtensionManager;
use App\Hooks\HookDispatcher;
use App\Kernel\Application;
use Extensions\Confession\DTO\Request\CreateAppealRequest;
use Extensions\Confession\DTO\Request\CreateCommentRequest;
use Extensions\Confession\DTO\Request\CreateConfessionRequest;
use Extensions\Confession\DTO\Request\ToggleReactionRequest;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use Extensions\Confession\Services\AppealService;
use Extensions\Confession\Services\CategoryOptionsSource;
use Extensions\Confession\Services\CommentService;
use Extensions\Confession\Services\ConfessionService;
use Extensions\Confession\Services\FaqGroupOptionsSource;
use Extensions\Confession\Services\ReactionService;
use PHPUnit\Framework\TestCase;

final class ConfessionServicesAndComponentDataTest extends TestCase
{
    private Application $app;
    private ConnectionManager $connection;
    private ExtensionManager $manager;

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
        $this->manager = $manager;

        $this->manager->install('menu');
        $this->manager->attach('menu');
        $this->manager->install('pagebuilder');
        $this->manager->attach('pagebuilder');
        $this->manager->install('confession');
        $this->manager->attach('confession');

        $seeder = $this->app->container()->get(ConfessionDatabaseSeeder::class);
        self::assertInstanceOf(ConfessionDatabaseSeeder::class, $seeder);
        $seeder->run();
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

    public function test_confession_comment_reaction_and_appeal_services_handle_domain_mutations(): void
    {
        $confessions = $this->app->container()->get(ConfessionService::class);
        $comments = $this->app->container()->get(CommentService::class);
        $reactions = $this->app->container()->get(ReactionService::class);
        $appeals = $this->app->container()->get(AppealService::class);

        self::assertInstanceOf(ConfessionService::class, $confessions);
        self::assertInstanceOf(CommentService::class, $comments);
        self::assertInstanceOf(ReactionService::class, $reactions);
        self::assertInstanceOf(AppealService::class, $appeals);

        $categories = $confessions->getCategoriesWithCounts(Locale::TR);
        $roles = $confessions->getAuthorRoles(Locale::TR);
        $firstCat = is_array($categories[0] ?? null) ? $categories[0] : [];
        $firstRole = is_array($roles[0] ?? null) ? $roles[0] : [];
        $firstCategoryId = is_int($firstCat['id'] ?? null) ? $firstCat['id'] : 1;
        $firstRoleId = is_int($firstRole['id'] ?? null) ? $firstRole['id'] : 1;

        $created = $confessions->create(
            new CreateConfessionRequest(
                category_id: $firstCategoryId,
                author_role_id: $firstRoleId,
                author_alias: 'Anonim #9100',
                title: 'Yeni İtiraf Test Başlığı',
                body: 'Bu itiraf metni en az on beş karakterden oluşmaktadır ve test amaçlıdır.',
                tags: 'iade, kargo',
            ),
            null,
            '127.0.0.1',
        );
        self::assertNotEmpty($created->slug());

        $detail = $confessions->findDetailBySlug($created->slug(), Locale::TR);
        self::assertIsArray($detail);
        self::assertSame('Yeni İtiraf Test Başlığı', $detail['title']);

        $confessionId = is_int($detail['id'] ?? null) ? $detail['id'] : 0;
        $comment = $comments->create(
            $confessionId,
            new CreateCommentRequest(
                author_alias: 'Anonim #9001',
                body: 'Bu yoruma katılıyorum, süreç çok doğru anlatılmış.',
                parent_id: 0,
                is_op_reply: 0,
            ),
            null,
            '127.0.0.1',
        );
        self::assertNotNull($comment->id());

        $thread = $comments->getThreadForConfession($confessionId);
        self::assertCount(1, $thread);

        $reactionRes = $reactions->toggle(
            new ToggleReactionRequest(
                target_type: 'confession',
                target_id: $confessionId,
                reaction_type: 'upvote',
            ),
            'test-reaction-fingerprint',
        );
        self::assertTrue($reactionRes['active'] ?? false);
        self::assertSame(2, $reactionRes['count'] ?? 0);

        $reactionResOff = $reactions->toggle(
            new ToggleReactionRequest(
                target_type: 'confession',
                target_id: $confessionId,
                reaction_type: 'upvote',
            ),
            'test-reaction-fingerprint',
        );
        self::assertFalse($reactionResOff['active'] ?? true);
        self::assertSame(1, $reactionResOff['count'] ?? -1);

        $appeal = $appeals->create(
            new CreateAppealRequest(
                confession_ref: '#8492',
                reason: 'personal_data',
                applicant_type: 'affected_person',
                contact_email: 'ornek@domain.com',
                details: 'İlgili içerikte kişisel verim yer almaktadır, kaldırılmasını talep ediyorum.',
                consent_given: 1,
            ),
            null,
            '127.0.0.1',
        );
        self::assertStringStartsWith('TRK-', $appeal->trackingCode());

        $lookup = $appeals->findStatusByTrackingCode($appeal->trackingCode(), Locale::TR);
        self::assertIsArray($lookup);
        self::assertSame($appeal->trackingCode(), $lookup['tracking_code'] ?? null);
        self::assertSame('pending', $lookup['status'] ?? null);
        self::assertNull($appeals->findStatusByTrackingCode('TRK-2026-000000', Locale::TR));

        $created->delete();
        $secondCreated = $confessions->create(
            new CreateConfessionRequest(
                category_id: $firstCategoryId,
                author_role_id: $firstRoleId,
                author_alias: 'Anonim #9101',
                title: 'Silme Sonrası Çakışmasız İtiraf',
                body: 'Soft delete sonrasında seri kod çakışması yaşanmamalıdır.',
                tags: 'iade',
            ),
            null,
            '127.0.0.1',
        );
        self::assertNotSame($created->serialCode(), $secondCreated->serialCode());

        $tagFiltered = $confessions->getFeed('all', 10, 1, Locale::TR, 'iade');
        self::assertGreaterThanOrEqual(1, $tagFiltered['total'] ?? 0);
        self::assertSame('iade', $tagFiltered['active_tag'] ?? '');
    }

    public function test_option_sources_and_component_data_hook_inject_localized_payloads(): void
    {
        $catOptions = $this->app->container()->get(CategoryOptionsSource::class);
        $faqOptions = $this->app->container()->get(FaqGroupOptionsSource::class);
        $hooks = $this->app->container()->get(HookDispatcher::class);

        self::assertInstanceOf(CategoryOptionsSource::class, $catOptions);
        self::assertInstanceOf(FaqGroupOptionsSource::class, $faqOptions);
        self::assertInstanceOf(HookDispatcher::class, $hooks);

        $categories = $catOptions->options();
        self::assertCount(6, $categories);
        self::assertArrayHasKey('all', $categories);

        $faqGroups = $faqOptions->options();
        self::assertCount(3, $faqGroups);

        $feedPayload = $hooks->filter('component.data', [], [
            'component' => 'confession-feed',
            'props' => ['category_slug' => 'all', 'per_page' => 5],
            'slot_context' => [],
            'locale' => 'tr',
        ]);
        self::assertIsArray($feedPayload);
        self::assertIsArray($feedPayload['feed'] ?? null);
        self::assertSame(5, $feedPayload['feed']['total'] ?? 0);
        self::assertIsArray($feedPayload['categories'] ?? null);
        self::assertIsArray($feedPayload['roles'] ?? null);
        self::assertCount(5, $feedPayload['categories']);
        self::assertCount(5, $feedPayload['roles']);

        $storyPayload = $hooks->filter('component.data', [], [
            'component' => 'story-stage',
            'props' => ['limit' => 5],
            'slot_context' => [],
            'locale' => 'en',
        ]);
        self::assertIsArray($storyPayload);
        self::assertIsArray($storyPayload['stories'] ?? null);
        self::assertCount(5, $storyPayload['stories']);

        $resolved = $hooks->filter('report.target.resolve', null, [
            'target_type' => 'confession',
            'target_id' => 1,
            'locale' => 'tr',
        ]);
        self::assertIsArray($resolved);
        self::assertTrue($resolved['exists'] ?? false);

        $moderated = $hooks->filter('report.target.moderate', false, [
            'target_type' => 'confession',
            'target_id' => 1,
            'action' => 'hide',
            'actor_id' => null,
            'ip' => '127.0.0.1',
        ]);
        self::assertTrue($moderated);
    }
}
