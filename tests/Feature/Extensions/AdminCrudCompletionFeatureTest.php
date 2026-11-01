<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Contracts\ConnectionInterface;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\Locale;
use App\Exceptions\NotFoundException;
use App\Extensions\ExtensionManager;
use App\Kernel\Application;
use App\Services\Admin\AdminAccessService;
use Extensions\Announcement\DTO\Request\CreateAnnouncementRequest;
use Extensions\Announcement\DTO\Request\UpdateAnnouncementStatusRequest;
use Extensions\Announcement\Services\AnnouncementAdminService;
use Extensions\Confession\Controllers\ConfessionAdminController;
use Extensions\Confession\DTO\Request\CreateAppealRequest;
use Extensions\Confession\DTO\Request\CreateCommentRequest;
use Extensions\Confession\DTO\Request\CreateConfessionRequest;
use Extensions\Confession\DTO\Request\ModerateCommentRequest;
use Extensions\Confession\DTO\Request\ModerateConfessionRequest;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use Extensions\Confession\Services\AppealService;
use Extensions\Confession\Services\CommentService;
use Extensions\Confession\Services\ConfessionAdminService;
use Extensions\Confession\Services\ConfessionService;
use Extensions\Franchise\Services\FranchiseService;
use Extensions\Media\DTO\Request\UpdateMediaMetadataRequest;
use Extensions\Media\Entities\MediaItem;
use Extensions\Media\Enums\MediaColumn;
use Extensions\Media\Repositories\MediaItemRepository;
use Extensions\Media\Services\MediaService;
use Extensions\Notification\DTO\Request\DeleteNotificationItemRequest;
use Extensions\Notification\Services\NotificationService;
use Extensions\Poll\DTO\Request\CreatePollRequest;
use Extensions\Poll\DTO\Request\UpdatePollStatusRequest;
use Extensions\Poll\Services\PollAdminService;
use Extensions\Poll\Services\PollService;
use Extensions\Report\DTO\Request\DeleteReportCaseRequest;
use Extensions\Report\DTO\Request\StoreReportCategoryRequest;
use Extensions\Report\DTO\Request\SubmitReportRequest;
use Extensions\Report\DTO\Request\UpdateReportCategoryRequest;
use Extensions\Report\Services\ReportService;
use Extensions\Seo\DTO\Request\StoreSeoMetaRuleRequest;
use Extensions\Seo\DTO\Request\StoreSeoRedirectRequest;
use Extensions\Seo\DTO\Request\UpdateSeoMetaRuleRequest;
use Extensions\Seo\DTO\Request\UpdateSeoRedirectRequest;
use Extensions\Seo\Services\SitemapService;
use Extensions\Ship\DTO\Request\CreateShipPairRequest;
use Extensions\Ship\DTO\Request\DeleteShipNameRequest;
use Extensions\Ship\DTO\Request\DeleteShipPairRequest;
use Extensions\Ship\DTO\Request\StoreShipNameRequest;
use Extensions\Ship\DTO\Request\UpdateShipNameRequest;
use Extensions\Ship\DTO\Request\UpdateShipStatusRequest;
use Extensions\Ship\Services\ShipService;
use Extensions\Wordfilter\DTO\Request\StoreWordfilterTermRequest;
use Extensions\Wordfilter\DTO\Request\UpdateWordfilterTermRequest;
use Extensions\Wordfilter\Services\WordfilterService;
use PHPUnit\Framework\TestCase;

final class AdminCrudCompletionFeatureTest extends TestCase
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

        foreach (['menu', 'pagebuilder', 'confession', 'announcement', 'poll', 'wordfilter', 'report', 'ship', 'franchise', 'seo', 'media', 'notification'] as $ext) {
            $extManager->install($ext);
            $extManager->attach($ext);
        }

        $seeder = $this->app->container()->get(ConfessionDatabaseSeeder::class);
        if ($seeder instanceof ConfessionDatabaseSeeder) {
            $seeder->run();
        }
    }

    public function test_confession_comment_and_appeal_admin_edit_and_delete(): void
    {
        $confessionService = $this->app->container()->get(ConfessionService::class);
        $commentService = $this->app->container()->get(CommentService::class);
        $appealService = $this->app->container()->get(AppealService::class);
        $adminService = $this->app->container()->get(ConfessionAdminService::class);
        $adminController = $this->app->container()->get(ConfessionAdminController::class);
        self::assertInstanceOf(ConfessionService::class, $confessionService);
        self::assertInstanceOf(CommentService::class, $commentService);
        self::assertInstanceOf(AppealService::class, $appealService);
        self::assertInstanceOf(ConfessionAdminService::class, $adminService);
        self::assertInstanceOf(ConfessionAdminController::class, $adminController);

        $confession = $confessionService->create(new CreateConfessionRequest(1, 1, 'old alias', 'Old Confession Title', 'Old confession body content for testing moderation.'));
        $cid = $confession->id() ?? 0;
        self::assertGreaterThan(0, $cid);

        $updatedConf = $adminService->moderateConfession(new ModerateConfessionRequest(id: $cid, status: 'published', title: 'Updated Confession Title', body: 'Updated confession body content after admin edit.', author_alias: 'updated alias'));
        self::assertSame('Updated Confession Title', $updatedConf->title());
        self::assertSame('Updated confession body content after admin edit.', $updatedConf->body());
        self::assertSame('updated alias', $updatedConf->authorAlias());

        $comment = $commentService->create($cid, new CreateCommentRequest('commenter1', 'Initial comment body text'));
        $commentId = $comment->id() ?? 0;
        self::assertGreaterThan(0, $commentId);

        $updatedComment = $adminService->moderateComment(new ModerateCommentRequest($commentId, 'published', 'Edited comment body text', 'edited commenter'));
        self::assertSame('Edited comment body text', $updatedComment->body());
        self::assertSame('edited commenter', $updatedComment->authorAlias());

        $appeal = $appealService->create(new CreateAppealRequest($confession->serialCode(), 'personal_data', 'student@example.edu.tr', 'Please remove personal identifier from post.', 1));
        $appealId = $appeal->id() ?? 0;
        self::assertGreaterThan(0, $appealId);

        $res = $adminController->index();
        self::assertSame(200, $res->getStatusCode());
        self::assertStringContainsString('Updated Confession Title', (string) $res->getBody());

        $adminService->deleteComment($commentId);
        $adminService->deleteAppeal($appealId);
        $adminService->deleteConfession($cid);

        $this->expectException(NotFoundException::class);
        $adminService->deleteConfession($cid);
    }

    public function test_announcement_poll_wordfilter_and_report_admin_edit_and_delete(): void
    {
        $announcementAdmin = new AnnouncementAdminService();
        $createdAnn = $announcementAdmin->createAnnouncement(new CreateAnnouncementRequest('Eski Duyuru Basligi', 'Old Announcement Title', 'Eski duyuru govde metni buradadir.', 'Old announcement body text is here.'), Locale::EN);
        $annId = is_int($createdAnn['id'] ?? null) ? $createdAnn['id'] : 0;
        self::assertGreaterThan(0, $annId);

        $updatedAnn = $announcementAdmin->updateStatusAndScope(new UpdateAnnouncementStatusRequest($annId, 'active', 'both', 'all', 'warning', 'Yeni Duyuru Basligi', 'New Announcement Title', 'Yeni duyuru govde metni buradadir.', 'New announcement body text is here.', 'ONEMLI', 'IMPORTANT', '', '', '', '', 1, 0), Locale::EN);
        self::assertSame('New Announcement Title', $updatedAnn['title_en'] ?? '');
        self::assertSame('Yeni Duyuru Basligi', $updatedAnn['title_tr'] ?? '');
        self::assertTrue((bool) ($updatedAnn['is_pinned'] ?? false));
        self::assertFalse((bool) ($updatedAnn['is_dismissible'] ?? true));

        $pollAdmin = $this->app->container()->get(PollAdminService::class);
        $pollService = $this->app->container()->get(PollService::class);
        self::assertInstanceOf(PollAdminService::class, $pollAdmin);
        self::assertInstanceOf(PollService::class, $pollService);

        $createdPoll = $pollAdmin->createPoll(new CreatePollRequest('En zor ders hangisi?', 'Which course is hardest?', 'Anatomi', 'Anatomy', 'Fizyoloji', 'Physiology'));
        $pollId = $createdPoll->id() ?? 0;
        self::assertGreaterThan(0, $pollId);

        $updatedPoll = $pollAdmin->updateStatus(new UpdatePollStatusRequest($pollId, 'active', 'both', 'all', 'Guncel soru: En zor ders?', 'Updated question: Hardest course?', 'Aciklama TR', 'Description EN', 'ANKET', 'POLL', 1, 1));
        $formattedPoll = $pollService->formatPoll($updatedPoll, Locale::EN);
        self::assertSame('Updated question: Hardest course?', $formattedPoll['question_en'] ?? '');
        self::assertSame('Guncel soru: En zor ders?', $formattedPoll['question_tr'] ?? '');
        self::assertTrue((bool) ($formattedPoll['is_pinned'] ?? false));
        self::assertTrue((bool) ($formattedPoll['allow_multiple'] ?? false));

        $wordfilter = new WordfilterService();
        $storedTerms = $wordfilter->storeTerms(new StoreWordfilterTermRequest('badtermalpha', 'word'));
        $storedItems = is_array($storedTerms['items'] ?? null) ? $storedTerms['items'] : [];
        $firstTerm = is_array($storedItems[0] ?? null) ? $storedItems[0] : [];
        $termId = is_int($firstTerm['id'] ?? null) ? $firstTerm['id'] : 0;
        self::assertGreaterThan(0, $termId);

        $updatedTerm = $wordfilter->updateTerm(new UpdateWordfilterTermRequest($termId, 'badtermomega', 'contains'));
        self::assertSame('badtermomega', $updatedTerm['term'] ?? '');
        self::assertSame('contains', $updatedTerm['match_mode'] ?? '');

        $reportService = $this->app->container()->get(ReportService::class);
        $confService = $this->app->container()->get(ConfessionService::class);
        self::assertInstanceOf(ReportService::class, $reportService);
        self::assertInstanceOf(ConfessionService::class, $confService);

        $cat = $reportService->storeCategory(new StoreReportCategoryRequest('Spam TR', 'Spam EN', 'Desc TR', 'Desc EN', 2, 7), Locale::EN);
        $catId = is_int($cat['id'] ?? null) ? $cat['id'] : 0;
        self::assertGreaterThan(0, $catId);

        $updatedCat = $reportService->updateCategory(new UpdateReportCategoryRequest($catId, 'Agir Spam TR', 'Severe Spam EN', 'Yeni TR', 'New EN', 4), Locale::EN);
        self::assertSame('Severe Spam EN', $updatedCat['name_en'] ?? '');
        self::assertSame('Agir Spam TR', $updatedCat['name_tr'] ?? '');
        self::assertSame(4, $updatedCat['severity'] ?? 0);
        self::assertSame(7, $updatedCat['sort_order'] ?? 0);

        $targetConf = $confService->create(new CreateConfessionRequest(1, 1, 'alias', 'Reportable Title', 'Reportable body text here for moderation testing.'));
        $submittedReport = $reportService->submitReport(new SubmitReportRequest('confession', $targetConf->id() ?? 0, $catId, 'Spam post'), Locale::EN, 'reporter-hash-xyz');
        $caseId = is_int($submittedReport['case_id'] ?? null) ? $submittedReport['case_id'] : 0;
        self::assertGreaterThan(0, $caseId);
        self::assertTrue($reportService->deleteCase(new DeleteReportCaseRequest($caseId)));
    }

    public function test_ship_franchise_seo_media_notification_and_audit_logs_admin_actions(): void
    {
        $shipService = new ShipService();
        $male = $shipService->createName(new StoreShipNameRequest('KeremTest', 'male', 15));
        $female = $shipService->createName(new StoreShipNameRequest('ZeynepTest', 'female', 12));
        $maleId = is_int($male['id'] ?? null) ? $male['id'] : 0;
        $femaleId = is_int($female['id'] ?? null) ? $female['id'] : 0;
        self::assertGreaterThan(0, $maleId);
        self::assertGreaterThan(0, $femaleId);

        $updatedMale = $shipService->updateName(new UpdateShipNameRequest($maleId, 'KeremCanTest', 'male', 5));
        self::assertSame('KeremCanTest', $updatedMale['name'] ?? '');
        self::assertSame(5, $updatedMale['rank'] ?? 0);

        $pair = $shipService->createPair(new CreateShipPairRequest($maleId, $femaleId, 'Great match'), 'voter-1');
        $shipId = is_int($pair['id'] ?? null) ? $pair['id'] : 0;
        self::assertGreaterThan(0, $shipId);

        $updatedPair = $shipService->updateStatus(new UpdateShipStatusRequest($shipId, 'approved', 'KerZey', 'Updated ship note', 99));
        self::assertSame('KerZey', $updatedPair['ship_nickname'] ?? '');
        self::assertSame('Updated ship note', $updatedPair['note'] ?? '');
        self::assertSame(99, $updatedPair['compatibility_score'] ?? 0);

        self::assertTrue($shipService->deletePair(new DeleteShipPairRequest($shipId)));
        self::assertTrue($shipService->deleteName(new DeleteShipNameRequest($maleId)));
        self::assertTrue($shipService->deleteName(new DeleteShipNameRequest($femaleId)));

        $franchise = new FranchiseService();
        $appRes = $franchise->submitApplication('ankaratest', 'Ankara Campus', 'Ali Veli', 'ali@ankara.edu.tr', 'Campus application', 'ip-hash-1');
        $appId = is_int($appRes['application_id'] ?? null) ? $appRes['application_id'] : 0;
        self::assertGreaterThan(0, $appId);
        self::assertTrue((bool) ($franchise->deleteApplication($appId)['ok'] ?? false));

        $siteRes = $franchise->createAndProvisionSite('izmirtest', 'Izmir Campus', 'Izmir board', 'owner@izmir.edu.tr');
        $siteId = is_int($siteRes['site_id'] ?? null) ? $siteRes['site_id'] : 0;
        self::assertGreaterThan(0, $siteId);
        self::assertTrue((bool) ($franchise->updateSite($siteId, 'izmirupdated', 'Izmir Updated', 'Updated desc', 'new@izmir.edu.tr')['ok'] ?? false));
        self::assertTrue((bool) ($franchise->deleteSite($siteId)['ok'] ?? false));

        $sitemap = $this->app->container()->get(SitemapService::class);
        self::assertInstanceOf(SitemapService::class, $sitemap);
        $rule = $sitemap->storeRule(new StoreSeoMetaRuleRequest('/en/test-seo', 'Old SEO Title', 'Old Desc'));
        self::assertNotNull($rule);
        $ruleId = (int) ($rule->id() ?? 0);
        $updatedRule = $sitemap->updateRule(new UpdateSeoMetaRuleRequest($ruleId, '/en/test-seo-updated', 'New SEO Title', 'New Desc', 'k1,k2', 'index,follow', '', '1'));
        self::assertNotNull($updatedRule);
        self::assertSame('/en/test-seo-updated', $updatedRule->pathPattern());
        self::assertTrue($sitemap->deleteRule($ruleId));

        $redirect = $sitemap->storeRedirect(new StoreSeoRedirectRequest('/old-url', '/new-url', 301));
        self::assertNotNull($redirect);
        $updatedRedirect = $sitemap->updateRedirect(new UpdateSeoRedirectRequest((int) ($redirect->id() ?? 0), '/old-url-2', '/new-url-2', 302, '1'));
        self::assertNotNull($updatedRedirect);
        self::assertSame('/old-url-2', $updatedRedirect->sourcePath());

        $savedMedia = (new MediaItemRepository())->save(new MediaItem([
            MediaColumn::UUID->value => '00000000-0000-4000-8000-000000000001',
            MediaColumn::FILENAME->value => 'sample.webp', MediaColumn::ORIGINAL_NAME->value => 'sample.png',
            MediaColumn::MIME_TYPE->value => 'image/webp', MediaColumn::SIZE_BYTES->value => 1024,
            MediaColumn::SHA256_HASH->value => str_repeat('a', 64),
        ]));
        $updatedMedia = (new MediaService())->updateMetadata(new UpdateMediaMetadataRequest((int) ($savedMedia->id() ?? 0), 'Alt EN', 'Caption EN', 'Alt TR', 'Caption TR'));
        self::assertSame('Alt EN', $updatedMedia['alt_text_en'] ?? '');

        $notifService = new NotificationService();
        $notif = $notifService->dispatch(1, 'system', 'Test Notification', 'Hello world', '/en');
        self::assertNotNull($notif);
        $notifService->deleteItem(new DeleteNotificationItemRequest((int) ($notif->id() ?? 0)));

        $adminAccess = $this->app->container()->get(AdminAccessService::class);
        self::assertInstanceOf(AdminAccessService::class, $adminAccess);
        $auditData = $adminAccess->auditLogsViewData('', 'all');
        self::assertArrayHasKey('filter_event_options', $auditData);
    }
}
