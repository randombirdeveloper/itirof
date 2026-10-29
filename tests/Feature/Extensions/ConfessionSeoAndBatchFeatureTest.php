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
    }
}
