<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Extensions\ExtensionManager;
use App\Kernel\Application;
use Extensions\Askbox\DTO\Request\StoreAskboxQuestionRequest;
use Extensions\Askbox\DTO\Request\SubmitAskboxAnswerRequest;
use Extensions\Askbox\Seeders\AskboxDatabaseSeeder;
use Extensions\Askbox\Services\AskboxService;
use Extensions\Campusboard\DTO\Request\ResolveCampusboardListingRequest;
use Extensions\Campusboard\DTO\Request\StoreCampusboardListingRequest;
use Extensions\Campusboard\Seeders\CampusboardDatabaseSeeder;
use Extensions\Campusboard\Services\CampusboardService;
use Extensions\Gamification\DTO\Request\StoreGamificationBadgeRequest;
use Extensions\Gamification\Seeders\GamificationDatabaseSeeder;
use Extensions\Gamification\Services\GamificationService;
use Extensions\Socialstudio\DTO\Request\StoreSocialstudioTemplateRequest;
use Extensions\Socialstudio\Seeders\SocialstudioDatabaseSeeder;
use Extensions\Socialstudio\Services\SocialstudioService;
use Extensions\Versus\DTO\Request\StoreVersusDuelRequest;
use Extensions\Versus\DTO\Request\VoteVersusDuelRequest;
use Extensions\Versus\Seeders\VersusDatabaseSeeder;
use Extensions\Versus\Services\VersusService;
use PHPUnit\Framework\TestCase;

final class CampusExpansionExtensionsFeatureTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        BaseEntity::setConnection($conn);

        $runner = $this->app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $runner->migrate(FileConfig::resolve(FileConfig::MIGRATIONS));

        $extManager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $extManager);

        foreach (['askbox', 'gamification', 'campusboard', 'socialstudio', 'versus'] as $ext) {
            $extManager->install($ext);
            $extManager->attach($ext);
        }
    }

    public function testAskboxGamificationCampusboardSocialstudioAndVersusLifecycle(): void
    {
        (new AskboxDatabaseSeeder())->run();
        $askbox = new AskboxService();
        $q = $askbox->storeQuestion(new StoreAskboxQuestionRequest('Kampuste en sevdigin fakulte hangisi?'));
        $qid = is_int($q['id'] ?? null) ? $q['id'] : 0;
        self::assertGreaterThan(0, $qid);
        $ans = $askbox->submitAnswer(new SubmitAskboxAnswerRequest($qid, 'MimarOgrenci', 'Mimarlik fakultesi bahcesi!'));
        self::assertSame('MimarOgrenci', $ans['author_alias'] ?? '');
        $publicData = $askbox->getPublicPageData();
        self::assertNotEmpty($publicData['answers']);

        (new GamificationDatabaseSeeder())->run();
        $gamification = new GamificationService();
        $badge = $gamification->storeBadge(new StoreGamificationBadgeRequest('KampusYildizi', 50));
        self::assertSame(50, $badge['min_karma'] ?? 0);
        $leaderboard = $gamification->getLeaderboardData();
        self::assertNotEmpty($leaderboard['badges']);
        self::assertNotEmpty($leaderboard['profiles']);

        (new CampusboardDatabaseSeeder())->run();
        $board = new CampusboardService();
        $listing = $board->storeListing(new StoreCampusboardListingRequest(
            'course_notes',
            'Diferansiyel Denklemler Vize Notu',
            'Temiz el yazisi PDF ders notlari.',
            'Muhendislik Binasi',
            'Matematikci',
        ));
        $listingId = is_int($listing['id'] ?? null) ? $listing['id'] : 0;
        self::assertGreaterThan(0, $listingId);
        $resolved = $board->toggleResolve(new ResolveCampusboardListingRequest($listingId));
        self::assertTrue((bool) ($resolved['is_resolved'] ?? false));

        (new SocialstudioDatabaseSeeder())->run();
        $studio = new SocialstudioService();
        $tpl = $studio->storeTemplate(new StoreSocialstudioTemplateRequest('Midnight Story', '9:16', 'midnight'));
        self::assertSame('9:16', $tpl['aspect_ratio'] ?? '');
        $svgStory = $studio->renderSvgCard(42, '9:16', 'Kampus geceleri unutulmaz.');
        self::assertStringContainsString('viewBox="0 0 1080 1920"', $svgStory);
        $svgSquare = $studio->renderSvgCard(42, '1:1', 'Kare paylasim.');
        self::assertStringContainsString('viewBox="0 0 1080 1080"', $svgSquare);

        (new VersusDatabaseSeeder())->run();
        $versus = new VersusService();
        $duel = $versus->storeDuel(new StoreVersusDuelRequest('Sabah Dersi Tercihi', 'Cay', 'Kahve'));
        $duelId = is_int($duel['id'] ?? null) ? $duel['id'] : 0;
        self::assertGreaterThan(0, $duelId);
        $voted = $versus->vote(new VoteVersusDuelRequest($duelId, 'b'), 'voter-hash-1');
        self::assertSame(1, $voted['votes_b'] ?? 0);

        $hooks = $this->app->container()->get(\App\Contracts\HookDispatcherInterface::class);
        self::assertInstanceOf(\App\Contracts\HookDispatcherInterface::class, $hooks);
        $widgets = $hooks->filter(\App\Enums\HookName::ADMIN_DASHBOARD_WIDGETS, []);
        self::assertIsArray($widgets);
        $keys = [];
        foreach ($widgets as $w) {
            if ($w instanceof \App\DTO\Admin\DashboardWidget) {
                $keys[] = $w->key;
            }
        }
        foreach (['askbox_answers', 'gamification_badges', 'campusboard_listings', 'socialstudio_templates', 'versus_duels'] as $expectedKey) {
            self::assertContains($expectedKey, $keys);
        }

        $this->expectException(\App\Exceptions\NotFoundException::class);
        $versus->vote(new VoteVersusDuelRequest(999999, 'a'), 'voter-hash-missing');
    }

    public function testCampusExpansionAdminTemplatesAndControllersRenderAndKarmaHookWorks(): void
    {
        (new GamificationDatabaseSeeder())->run();
        $hooks = $this->app->container()->get(\App\Contracts\HookDispatcherInterface::class);
        self::assertInstanceOf(\App\Contracts\HookDispatcherInterface::class, $hooks);
        $hooks->dispatch('confession.created', ['author_alias' => 'KarmaTestUser']);

        $gamificationAdmin = $this->app->container()->get(\Extensions\Gamification\Controllers\GamificationAdminController::class);
        self::assertInstanceOf(\Extensions\Gamification\Controllers\GamificationAdminController::class, $gamificationAdmin);
        $adminHtml = (string) $gamificationAdmin->index()->getBody();
        self::assertStringContainsString('KarmaTestUser', $adminHtml);
        self::assertStringContainsString('GeceBaykusu', $adminHtml);

        $studioController = $this->app->container()->get(\Extensions\Socialstudio\Controllers\SocialstudioController::class);
        self::assertInstanceOf(\Extensions\Socialstudio\Controllers\SocialstudioController::class, $studioController);
        $cardReq = (new \App\Http\Message\ServerRequest('GET', 'http://localhost/en/social-studio/card/77?ratio=1:1&quote=A%27B', ['Host' => 'localhost']))
            ->withQueryParams(['ratio' => '1:1', 'quote' => "A'B"])
            ->withAttribute('route_params', ['id' => '77']);
        $cardRes = $studioController->card($cardReq);
        $svg = (string) $cardRes->getBody();
        self::assertStringContainsString('itirof #77', $svg);

        $studioService = $this->app->container()->get(SocialstudioService::class);
        self::assertInstanceOf(SocialstudioService::class, $studioService);
        $adminList = $studioService->listForAdmin();
        $exports = is_array($adminList['exports'] ?? null) ? $adminList['exports'] : [];
        self::assertNotEmpty($exports);
        $firstExport = is_array($exports[0] ?? null) ? $exports[0] : [];
        self::assertSame("A'B", $firstExport['quote_text'] ?? '');

        $studioAdmin = $this->app->container()->get(\Extensions\Socialstudio\Controllers\SocialstudioAdminController::class);
        self::assertInstanceOf(\Extensions\Socialstudio\Controllers\SocialstudioAdminController::class, $studioAdmin);
        self::assertSame(200, $studioAdmin->index()->getStatusCode());

        $versusAdmin = $this->app->container()->get(\Extensions\Versus\Controllers\VersusAdminController::class);
        self::assertInstanceOf(\Extensions\Versus\Controllers\VersusAdminController::class, $versusAdmin);
        self::assertSame(200, $versusAdmin->index()->getStatusCode());
    }

    public function testCampusExpansionAdminUpdateAndDeleteOperationsAndPermissionCatalog(): void
    {
        $askbox = new AskboxService();
        $q = $askbox->storeQuestion(new StoreAskboxQuestionRequest('Eski soru metni nedir?'));
        $qid = is_int($q['id'] ?? null) ? $q['id'] : 0;
        $updatedQ = $askbox->updateQuestion(new \Extensions\Askbox\DTO\Request\UpdateAskboxQuestionRequest($qid, 'Yeni guncel soru metni nedir?', 0));
        self::assertSame('Yeni guncel soru metni nedir?', $updatedQ['question_text'] ?? '');
        self::assertFalse((bool) ($updatedQ['is_active'] ?? true));
        $askbox->deleteQuestion(new \Extensions\Askbox\DTO\Request\DeleteAskboxQuestionRequest($qid));

        $gamification = new GamificationService();
        $badge = $gamification->storeBadge(new StoreGamificationBadgeRequest('DenemeRozeti', 25));
        $badgeId = is_int($badge['id'] ?? null) ? $badge['id'] : 0;
        $updatedBadge = $gamification->updateBadge(new \Extensions\Gamification\DTO\Request\UpdateGamificationBadgeRequest($badgeId, 'UstaRozeti', 75));
        self::assertSame('UstaRozeti', $updatedBadge['title'] ?? '');
        self::assertSame(75, $updatedBadge['min_karma'] ?? 0);
        $gamification->deleteBadge(new \Extensions\Gamification\DTO\Request\DeleteGamificationBadgeRequest($badgeId));

        $awarded = $gamification->awardKarma('ProfilTestUser', 10);
        $profileId = $awarded !== null && $awarded->id() !== null ? (int) $awarded->id() : 0;
        self::assertGreaterThan(0, $profileId);
        $updatedProf = $gamification->updateProfile(new \Extensions\Gamification\DTO\Request\UpdateGamificationProfileRequest($profileId, 120, 9));
        self::assertSame(120, $updatedProf['karma_points'] ?? 0);
        self::assertSame(9, $updatedProf['streak_days'] ?? 0);

        $board = new CampusboardService();
        $listing = $board->storeListing(new StoreCampusboardListingRequest('lost_found', 'Kayip Saat', 'Kutuphanede unutuldu.', 'Merkez Kutuphane', 'Ogrenci1'));
        $listingId = is_int($listing['id'] ?? null) ? $listing['id'] : 0;
        $updatedListing = $board->updateListing(new \Extensions\Campusboard\DTO\Request\UpdateCampusboardListingRequest($listingId, 'roommate', 'Ev Arkadasi', 'Muhendislik'));
        self::assertSame('roommate', $updatedListing['board_type'] ?? '');
        self::assertSame('Ev Arkadasi', $updatedListing['title'] ?? '');
        $board->deleteListing(new \Extensions\Campusboard\DTO\Request\DeleteCampusboardListingRequest($listingId));

        $studio = new SocialstudioService();
        $tpl = $studio->storeTemplate(new StoreSocialstudioTemplateRequest('Old Theme', '1:1', 'midnight'));
        $tplId = is_int($tpl['id'] ?? null) ? $tpl['id'] : 0;
        $updatedTpl = $studio->updateTemplate(new \Extensions\Socialstudio\DTO\Request\UpdateSocialstudioTemplateRequest($tplId, 'Ocean Story', '9:16', 'ocean'));
        self::assertSame('Ocean Story', $updatedTpl['title'] ?? '');
        self::assertSame('9:16', $updatedTpl['aspect_ratio'] ?? '');
        self::assertSame('ocean', $updatedTpl['gradient_preset'] ?? '');
        $studio->deleteTemplate(new \Extensions\Socialstudio\DTO\Request\DeleteSocialstudioTemplateRequest($tplId));

        $versus = new VersusService();
        $duel = $versus->storeDuel(new StoreVersusDuelRequest('Eski Baslik', 'Secenek 1', 'Secenek 2'));
        $duelId = is_int($duel['id'] ?? null) ? $duel['id'] : 0;
        $updatedDuel = $versus->updateDuel(new \Extensions\Versus\DTO\Request\UpdateVersusDuelRequest($duelId, 'Yeni Baslik', 'Secenek A', 'Secenek B', 0));
        self::assertSame('Yeni Baslik', $updatedDuel['title'] ?? '');
        self::assertFalse((bool) ($updatedDuel['is_active'] ?? true));
        $versus->deleteDuel(new \Extensions\Versus\DTO\Request\DeleteVersusDuelRequest($duelId));

        $catalogService = $this->app->container()->get(\App\Services\Admin\PermissionCatalogService::class);
        self::assertInstanceOf(\App\Services\Admin\PermissionCatalogService::class, $catalogService);
        self::assertSame('Editorial Manager', $catalogService->roleTitle('editor', 'editor'));
        self::assertSame('Guest Visitor', $catalogService->roleTitle('guest', 'guest'));
        $built = $catalogService->buildCatalog(['admin.access', 'user.view']);
        self::assertSame(2, $built['granted_count']);
        self::assertSame(1, $built['active_categories_count']);
    }
}
