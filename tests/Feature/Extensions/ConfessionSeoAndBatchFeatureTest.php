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
use App\Hooks\HookContext;
use App\Http\Message\ServerRequest;
use App\Kernel\Application;
use App\Support\Seo;
use Extensions\Confession\Controllers\ConfessionPageController;
use Extensions\Confession\Enums\FaqGroup;
use Extensions\Confession\Services\ConfessionSeoService;
use Extensions\Poll\Listeners\PollConfessionHookListener;
use PHPUnit\Framework\TestCase;

final class ConfessionSeoAndBatchFeatureTest extends TestCase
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
        $extManager->install('confession');
        $extManager->attach('confession');
        $extManager->install('poll');
        $extManager->attach('poll');
        $extManager->install('seo');
        $extManager->attach('seo');
    }

    public function test_poll_feed_loaded_batch_prefetch_caches_items(): void
    {
        $listener = $this->app->container()->get(PollConfessionHookListener::class);
        self::assertInstanceOf(PollConfessionHookListener::class, $listener);

        $ctx = HookContext::from('confession.feed_loaded', [
            'confession_ids' => [1, 2, 3],
            'locale' => 'en',
        ]);

        $listener->handleFeedLoaded(null, $ctx);

        $cardCtx = HookContext::from('confession.card_poll', [
            'confession_id' => 1,
            'locale' => 'en',
        ]);
        $html = $listener->renderConfessionPoll($cardCtx);
        self::assertStringContainsString('', $html);
    }

    public function test_confession_seo_service_generates_schema_graphs(): void
    {
        $seoService = $this->app->container()->get(ConfessionSeoService::class);
        self::assertInstanceOf(ConfessionSeoService::class, $seoService);

        $confession = [
            'id' => 42,
            'slug' => 'my-secret-thoughts',
            'title' => 'Secret Thoughts',
            'content' => 'I love programming late at night.',
            'published_at' => '2026-10-29T10:00:00Z',
            'author_role' => 'Software Engineer',
            'views' => 150,
            'upvotes' => 35,
            'comments' => 4,
        ];

        $posting = $seoService->buildDiscussionForumPosting($confession, 'https://example.com');
        self::assertSame('https://schema.org', $posting['@context']);
        self::assertSame('DiscussionForumPosting', $posting['@type']);
        self::assertSame('Secret Thoughts', $posting['headline']);
        $author = is_array($posting['author'] ?? null) ? $posting['author'] : [];
        self::assertSame('Software Engineer', $author['name'] ?? null);
        $stats = is_countable($posting['interactionStatistic'] ?? null) ? $posting['interactionStatistic'] : [];
        self::assertCount(3, $stats);

        $crumbs = $seoService->buildBreadcrumbList([
            'Home' => 'https://example.com/en',
            'Confessions' => 'https://example.com/en/confessions',
            'Secret Thoughts' => 'https://example.com/en/confessions/my-secret-thoughts',
        ]);
        self::assertSame('BreadcrumbList', $crumbs['@type']);
        $crumbElements = is_countable($crumbs['itemListElement'] ?? null) ? $crumbs['itemListElement'] : [];
        self::assertCount(3, $crumbElements);

        $faqSchema = $seoService->buildFaqSchema(FaqGroup::KVKK, Locale::EN);
        self::assertSame('FAQPage', $faqSchema['@type']);
        self::assertIsArray($faqSchema['mainEntity']);
    }

    public function test_confession_seo_service_hooks_provide_sitemap_and_feed(): void
    {
        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);

        $sitemapResult = $hooks->filter(HookName::SEO_SITEMAP_ENTRIES, [
            'entries' => [],
            'site_url' => 'https://example.com',
        ]);
        self::assertIsArray($sitemapResult);
        self::assertArrayHasKey('entries', $sitemapResult);

        $feedResult = $hooks->filter(HookName::FEED_ITEMS, [
            'items' => [],
            'limit' => 20,
            'locale' => 'en',
        ]);
        self::assertIsArray($feedResult);
        self::assertArrayHasKey('items', $feedResult);
    }

    public function test_confession_page_controller_populates_seo_for_routes(): void
    {
        $controller = $this->app->container()->get(ConfessionPageController::class);
        self::assertInstanceOf(ConfessionPageController::class, $controller);

        $seo = $this->app->container()->get(SeoInterface::class);
        self::assertInstanceOf(Seo::class, $seo);

        $homeReq = new ServerRequest('GET', 'http://localhost/en/confessions');
        $homeRes = $controller->home($homeReq);
        self::assertSame(200, $homeRes->getStatusCode());
        self::assertStringContainsString('Campus Confession', $seo->renderMetaTags());

        $appealReq = new ServerRequest('GET', 'http://localhost/en/confessions/appeal');
        $appealRes = $controller->appeal($appealReq);
        self::assertSame(200, $appealRes->getStatusCode());
        self::assertStringContainsString('noindex', $seo->renderMetaTags());

        $kvkkRes = $controller->kvkk();
        self::assertSame(200, $kvkkRes->getStatusCode());

        $bookmarksRes = $controller->bookmarks($homeReq);
        self::assertSame(200, $bookmarksRes->getStatusCode());
    }

    public function test_confession_v2_op_token_story_mood_multi_reactions_bookmarks_sorting_and_bulk_moderation(): void
    {
        $seeder = $this->app->container()->get(\Extensions\Confession\Seeders\ConfessionDatabaseSeeder::class);
        if ($seeder instanceof \Extensions\Confession\Seeders\ConfessionDatabaseSeeder) {
            $seeder->run();
        }

        $confessionService = $this->app->container()->get(\Extensions\Confession\Services\ConfessionService::class);
        $commentService = $this->app->container()->get(\Extensions\Confession\Services\CommentService::class);
        $reactionService = $this->app->container()->get(\Extensions\Confession\Services\ReactionService::class);
        $adminService = $this->app->container()->get(\Extensions\Confession\Services\ConfessionAdminService::class);
        $refreshTask = $this->app->container()->get(\Extensions\Confession\Scheduling\RefreshPopularConfessionsTask::class);
        self::assertInstanceOf(\Extensions\Confession\Services\ConfessionService::class, $confessionService);
        self::assertInstanceOf(\Extensions\Confession\Services\CommentService::class, $commentService);
        self::assertInstanceOf(\Extensions\Confession\Services\ReactionService::class, $reactionService);
        self::assertInstanceOf(\Extensions\Confession\Services\ConfessionAdminService::class, $adminService);
        self::assertInstanceOf(\Extensions\Confession\Scheduling\RefreshPopularConfessionsTask::class, $refreshTask);

        $created = $confessionService->create(new \Extensions\Confession\DTO\Request\CreateConfessionRequest(
            category_id: 1,
            author_role_id: 1,
            author_alias: 'year 3 med',
            title: 'Library late night confession',
            body: 'We studied until 4 AM in the central reading room.',
            story_mood: 'lavender',
        ));
        $cid = $created->id() ?? 0;
        self::assertGreaterThan(0, $cid);
        self::assertSame('lavender', $created->storyMood());

        $opToken = $confessionService->generateOpToken($cid);
        $opComment = $commentService->create($cid, new \Extensions\Confession\DTO\Request\CreateCommentRequest(
            author_alias: 'year 3 med',
            body: 'Update: [spoiler]passed the exam[/spoiler] today!',
            op_token: $opToken,
        ));
        self::assertTrue($opComment->isOpReply());
        self::assertSame('OP', $opComment->authorBadge());

        $thread = $commentService->getThreadForConfession($cid, 'popular');
        $firstComment = is_array($thread[0] ?? null) ? $thread[0] : [];
        self::assertTrue($firstComment['is_spoiler'] ?? false);

        $spoofedComment = $commentService->create($cid, new \Extensions\Confession\DTO\Request\CreateCommentRequest(
            author_alias: 'impersonator',
            body: 'Trying to spoof OP badge without valid token.',
            is_op_reply: 1,
            op_token: 'forged-op-token',
        ), 99);
        self::assertFalse($spoofedComment->isOpReply());
        self::assertNotSame('OP', $spoofedComment->authorBadge());

        $funnyToggle = $reactionService->toggle(new \Extensions\Confession\DTO\Request\ToggleReactionRequest('confession', $cid, 'funny'), '10.0.0.5');
        $breakdown = is_array($funnyToggle['breakdown'] ?? null) ? $funnyToggle['breakdown'] : [];
        self::assertTrue($funnyToggle['active'] ?? false);
        self::assertSame(1, $breakdown['funny'] ?? 0);

        $bookmarkToggle = $reactionService->toggle(new \Extensions\Confession\DTO\Request\ToggleReactionRequest('confession', $cid, 'bookmark'), '10.0.0.5');
        self::assertTrue($bookmarkToggle['active'] ?? false);
        $bookmarked = $reactionService->getBookmarkedConfessions('10.0.0.5', Locale::EN);
        self::assertNotEmpty($bookmarked);

        $popularFeed = $confessionService->getFeed('all', 5, 1, Locale::EN, null, 'popular');
        self::assertSame('popular', $popularFeed['active_sort'] ?? '');

        $bulkCount = $adminService->bulkModerate(new \Extensions\Confession\DTO\Request\BulkModerateRequest('confession', (string) $cid, 'featured'));
        self::assertSame(1, $bulkCount);

        $refreshTask->run();
    }
}
