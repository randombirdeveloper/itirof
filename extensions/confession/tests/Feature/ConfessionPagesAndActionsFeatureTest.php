<?php

declare(strict_types=1);

namespace Extensions\Confession\Tests\Feature;

use App\Config\FileConfig;
use App\Contracts\HttpKernelInterface;
use App\Contracts\TranslatorInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Extensions\ExtensionManager;
use App\Extensions\ThemeManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use App\Kernel\HttpKernel;
use Extensions\Confession\Entities\Appeal;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Enums\AppealNotificationChannel;
use Extensions\Confession\Enums\AppealRequestedAction;
use Extensions\Confession\Enums\AppealTargetType;
use Extensions\Confession\Enums\AppealUrgency;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class ConfessionPagesAndActionsFeatureTest extends TestCase
{
    private Application $app;
    private ConnectionManager $connection;
    private ExtensionManager $manager;
    private HttpKernel $httpKernel;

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

        $themes = $this->app->container()->get(ThemeManager::class);
        self::assertInstanceOf(ThemeManager::class, $themes);
        $themes->activate('default');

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

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernel::class, $kernel);
        $this->httpKernel = $kernel;
    }

    protected function tearDown(): void
    {
        try {
            $this->manager->detach('confession');
            $this->manager->uninstall('confession');
        } catch (\Throwable) {
        }
        try {
            $this->manager->detach('pagebuilder');
            $this->manager->uninstall('pagebuilder');
        } catch (\Throwable) {
        }
        try {
            $this->manager->detach('menu');
            $this->manager->uninstall('menu');
        } catch (\Throwable) {
        }
    }

    public function test_home_submit_detail_appeal_and_kvkk_pages_render_in_tr_and_en_via_pagebuilder_slots(): void
    {
        $firstConfession = Confession::query()->first();
        self::assertInstanceOf(Confession::class, $firstConfession);
        $slug = $firstConfession->slug();

        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);

        $translator->setLocale(Locale::TR);
        self::assertSame(HttpStatus::OK->value, $this->dispatchGet('/')->getStatusCode());
        self::assertSame(HttpStatus::OK->value, $this->dispatchGet('/tr')->getStatusCode());
        $trHome = $this->dispatchGet('/tr/itiraflar');
        self::assertSame(HttpStatus::OK->value, $trHome->getStatusCode());
        $trHomeBody = (string) $trHome->getBody();
        self::assertStringContainsString('Söylenmemiş ne varsa, burada.', $trHomeBody);
        self::assertStringContainsString('Son İtiraflar', $trHomeBody);
        self::assertStringContainsString('class="confession-feed-section"', $trHomeBody);
        self::assertStringContainsString('data-menu-slug="header-main"', $trHomeBody);
        self::assertStringContainsString('/tr/itiraf-et', $trHomeBody);

        $trSubmit = $this->dispatchGet('/tr/itiraf-et');
        self::assertSame(HttpStatus::OK->value, $trSubmit->getStatusCode());
        $trSubmitBody = (string) $trSubmit->getBody();
        self::assertStringContainsString('Yeni İtiraf &amp; Topluluk Anketi Oluştur', $trSubmitBody);
        self::assertStringContainsString('id="confession-composer"', $trSubmitBody);

        $trDetail = $this->dispatchGet('/tr/itiraf/' . $slug);
        self::assertSame(HttpStatus::OK->value, $trDetail->getStatusCode());
        $trDetailBody = (string) $trDetail->getBody();
        self::assertStringContainsString('class="detail-confession-card"', $trDetailBody);
        self::assertStringContainsString('class="comments-panel"', $trDetailBody);
        self::assertStringContainsString($firstConfession->serialCode(), $trDetailBody);

        $trAppeal = $this->dispatchGet('/tr/itiraz-kaldirma');
        self::assertSame(HttpStatus::OK->value, $trAppeal->getStatusCode());
        $trAppealBody = (string) $trAppeal->getBody();
        self::assertStringContainsString('class="appeal-form-card"', $trAppealBody);
        self::assertStringContainsString('class="process-steps-section"', $trAppealBody);
        self::assertStringContainsString('name="target_content_type"', $trAppealBody);
        self::assertStringContainsString('name="urgency_level"', $trAppealBody);
        self::assertStringContainsString('name="requested_action"', $trAppealBody);
        self::assertStringContainsString('name="notification_preference"', $trAppealBody);

        $trKvkk = $this->dispatchGet('/tr/kvkk-aydinlatma');
        self::assertSame(HttpStatus::OK->value, $trKvkk->getStatusCode());
        $trKvkkBody = (string) $trKvkk->getBody();
        self::assertStringContainsString('class="kvkk-matrix-section"', $trKvkkBody);

        $translator->setLocale(Locale::EN);
        $enHome = $this->dispatchGet('/en/confessions');
        self::assertSame(HttpStatus::OK->value, $enHome->getStatusCode());
        $enHomeBody = (string) $enHome->getBody();
        self::assertStringContainsString('Everything left unspoken is right here.', $enHomeBody);
        self::assertStringContainsString('Recent Confessions', $enHomeBody);

        $enSubmit = $this->dispatchGet('/en/write-confession');
        self::assertSame(HttpStatus::OK->value, $enSubmit->getStatusCode());
        self::assertStringContainsString('Write a Confession &amp; Attach a Community Poll', (string) $enSubmit->getBody());

        $enAppeal = $this->dispatchGet('/en/appeal-removal');
        self::assertSame(HttpStatus::OK->value, $enAppeal->getStatusCode());
        self::assertStringContainsString('Official Content Removal Form', (string) $enAppeal->getBody());

        $enKvkk = $this->dispatchGet('/en/privacy-kvkk');
        self::assertSame(HttpStatus::OK->value, $enKvkk->getStatusCode());
        self::assertStringContainsString('Data Category, Purpose &amp; Retention Matrix', (string) $enKvkk->getBody());
    }

    public function test_action_endpoints_store_confession_comment_reaction_and_appeal(): void
    {
        $storeResp = $this->dispatchPost('/tr/itiraflar/gonder', [
            'category_id' => 1,
            'author_role_id' => 1,
            'author_alias' => 'Anonim #7711',
            'title' => 'HTTP Action Test İtiraf Başlığı',
            'body' => 'Bu içerik HTTP action controller üzerinden gönderilmiştir ve geçerlidir.',
            'tags' => 'yazilim, ajans',
        ]);
        self::assertSame(HttpStatus::CREATED->value, $storeResp->getStatusCode());
        $storeJson = json_decode((string) $storeResp->getBody(), true);
        self::assertIsArray($storeJson);
        self::assertSame('ok', $storeJson['status'] ?? null);
        $storeData = is_array($storeJson['data'] ?? null) ? $storeJson['data'] : [];
        $confessionId = is_int($storeData['id'] ?? null) ? $storeData['id'] : 1;

        $commentResp = $this->dispatchPost('/tr/itiraflar/' . $confessionId . '/yorumlar', [
            'author_alias' => 'Anonim #8822',
            'body' => 'Çok yerinde bir tespit, kesinlikle katılıyorum.',
            'parent_id' => 0,
            'is_op_reply' => 0,
        ]);
        self::assertSame(HttpStatus::CREATED->value, $commentResp->getStatusCode());
        $commentJson = json_decode((string) $commentResp->getBody(), true);
        self::assertIsArray($commentJson);
        self::assertSame('ok', $commentJson['status'] ?? null);

        $reactResp = $this->dispatchPost('/tr/itiraflar/reaksiyon/degistir', [
            'target_type' => 'confession',
            'target_id' => $confessionId,
            'reaction_type' => 'upvote',
        ]);
        self::assertSame(HttpStatus::OK->value, $reactResp->getStatusCode());
        $reactJson = json_decode((string) $reactResp->getBody(), true);
        self::assertIsArray($reactJson);
        $reactData = is_array($reactJson['data'] ?? null) ? $reactJson['data'] : [];
        self::assertTrue($reactData['active'] ?? false);

        $appealResp = $this->dispatchPost('/tr/itiraz-kaldirma/gonder', [
            'confession_ref' => '#8492',
            'target_content_type' => AppealTargetType::POLL->value,
            'reason' => 'personal_data',
            'urgency_level' => AppealUrgency::CRITICAL->value,
            'requested_action' => AppealRequestedAction::ANONYMIZE_REDACT->value,
            'applicant_type' => 'legal_representative',
            'applicant_full_name' => 'Av. Deniz Yılmaz',
            'contact_email' => 'hukuk@ornek.com',
            'contact_phone' => '+90 532 000 00 00',
            'notification_preference' => AppealNotificationChannel::EMAIL_AND_CODE->value,
            'content_url' => 'https://kampus.local/tr/itiraf/itiraf-8492',
            'evidence_reference' => 'Noter Tespit #2026-104',
            'details' => 'İlgili içerikte kişisel verim bulunduğu için kaldırılmasını talep ediyorum.',
            'good_faith_declared' => 1,
            'consent_given' => 1,
        ]);
        self::assertSame(HttpStatus::CREATED->value, $appealResp->getStatusCode());
        $appealJson = json_decode((string) $appealResp->getBody(), true);
        self::assertIsArray($appealJson);
        $appealData = is_array($appealJson['data'] ?? null) ? $appealJson['data'] : [];
        $trackingCode = is_string($appealData['tracking_code'] ?? null) ? $appealData['tracking_code'] : '';
        self::assertStringStartsWith('TRK-', $trackingCode);

        $savedAppeal = Appeal::query()->where('tracking_code', $trackingCode)->first();
        self::assertInstanceOf(Appeal::class, $savedAppeal);
        self::assertSame(AppealTargetType::POLL->value, $savedAppeal->targetContentType());
        self::assertSame(AppealUrgency::CRITICAL->value, $savedAppeal->urgencyLevel());
        self::assertSame(AppealRequestedAction::ANONYMIZE_REDACT->value, $savedAppeal->requestedAction());
        self::assertSame(AppealNotificationChannel::EMAIL_AND_CODE->value, $savedAppeal->notificationPreference());
        self::assertSame('Av. Deniz Yılmaz', $savedAppeal->applicantFullName());
        self::assertSame('+90 532 000 00 00', $savedAppeal->contactPhone());
        self::assertTrue($savedAppeal->goodFaithDeclared());

        $lookupResp = $this->dispatchPost('/tr/itiraz-kaldirma/durum', [
            'tracking_code' => $trackingCode,
        ]);
        self::assertSame(HttpStatus::OK->value, $lookupResp->getStatusCode());
        $lookupJson = json_decode((string) $lookupResp->getBody(), true);
        self::assertIsArray($lookupJson);
        $lookupData = is_array($lookupJson['data'] ?? null) ? $lookupJson['data'] : [];
        self::assertSame('pending', $lookupData['status'] ?? null);

        $appealPageLookup = $this->dispatchGet('/tr/itiraz-kaldirma?tracking_code=' . $trackingCode);
        self::assertSame(HttpStatus::OK->value, $appealPageLookup->getStatusCode());
        $appealLookupBody = (string) $appealPageLookup->getBody();
        self::assertStringContainsString('data-tracking-status="pending"', $appealLookupBody);
        self::assertStringContainsString($trackingCode, $appealLookupBody);

        $tagFilteredHome = $this->dispatchGet('/tr/itiraflar?tag=yazilim');
        self::assertSame(HttpStatus::OK->value, $tagFilteredHome->getStatusCode());
        $tagFilteredBody = (string) $tagFilteredHome->getBody();
        self::assertStringContainsString('data-active-tag-badge="yazilim"', $tagFilteredBody);
        self::assertStringContainsString('HTTP Action Test İtiraf Başlığı', $tagFilteredBody);

        $createdConfession = Confession::query()->find($confessionId);
        self::assertInstanceOf(Confession::class, $createdConfession);
        $beforeViews = $createdConfession->viewCount();

        $detailResp = $this->dispatchGet('/tr/itiraf/' . $createdConfession->slug());
        self::assertSame(HttpStatus::OK->value, $detailResp->getStatusCode());

        $reloadedConfession = Confession::query()->find($confessionId);
        self::assertInstanceOf(Confession::class, $reloadedConfession);
        self::assertSame($beforeViews + 1, $reloadedConfession->viewCount());
    }

    private function dispatchGet(string $path): ResponseInterface
    {
        $uri = new Uri('http://localhost' . $path);
        $queryParams = [];
        parse_str($uri->getQuery(), $queryParams);
        $request = new ServerRequest(
            method: HttpMethod::GET->value,
            uri: $uri,
            queryParams: $queryParams,
        );

        return $this->httpKernel->dispatchRoute($request);
    }

    private function dispatchPost(string $path, array $body): ResponseInterface
    {
        $request = new ServerRequest(
            method: HttpMethod::POST->value,
            uri: new Uri('http://localhost' . $path),
            parsedBody: $body,
            serverParams: ['REMOTE_ADDR' => '127.0.0.1'],
        );

        return $this->httpKernel->dispatchRoute($request);
    }
}
