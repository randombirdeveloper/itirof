<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CacheStoreInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SessionInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\CacheKey;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\SessionKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Extensions\ExtensionManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use Extensions\Announcement\Enums\AnnouncementPermission;
use Extensions\Confession\Enums\ConfessionPermission;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use Extensions\Media\Enums\MediaPermission;
use Extensions\Pagebuilder\Enums\PagebuilderPermission;
use Extensions\Poll\Enums\PollPermission;
use Extensions\Report\Enums\ReportPermission;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class AdminUxAndMultilingualOverhaulFeatureTest extends TestCase
{
    private Application $app;
    private HttpKernelInterface $kernel;
    private SessionInterface $session;
    private CsrfGuardInterface $csrf;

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

        $extManager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $extManager);
        foreach (['menu', 'pagebuilder', 'confession', 'announcement', 'poll', 'report', 'media'] as $slug) {
            $extManager->install($slug);
            $extManager->attach($slug);
        }

        $seeder = $this->app->container()->get(ConfessionDatabaseSeeder::class);
        self::assertInstanceOf(ConfessionDatabaseSeeder::class, $seeder);
        $seeder->run();

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);
        $this->kernel = $kernel;

        $session = $this->app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $this->session = $session;

        $csrf = $this->app->container()->get(CsrfGuardInterface::class);
        self::assertInstanceOf(CsrfGuardInterface::class, $csrf);
        $this->csrf = $csrf;
    }

    public function test_multilingual_content_setting_automatic_locale_fallback_and_admin_ux_components(): void
    {
        $admin = $this->createAdminUser('ux_admin@example.com');
        $this->loginAs($admin);

        $themesHtml = (string) $this->get('/en/admin/themes')->getBody();
        self::assertStringContainsString('name="multilingual_content"', $themesHtml);
        self::assertStringContainsString('data-sweet-confirm-modal', $themesHtml);
        self::assertStringContainsString('data-admin-view-root="themes"', $themesHtml);

        $annPageHtml = (string) $this->get('/en/admin/announcements')->getBody();
        self::assertStringContainsString('admin-locale-tabs', $annPageHtml);
        self::assertStringContainsString('data-tab-target="tr"', $annPageHtml);
        self::assertStringNotContainsString('data-tab-trigger=', $annPageHtml);
        self::assertStringContainsString('data-admin-view-root="announcement"', $annPageHtml);

        $blankAnn = $this->post('/en/admin/announcements/create', [
            'page_scope' => 'all', 'variant' => 'primary', 'placement' => 'both', 'status' => 'active',
            'title_tr' => '   ', 'title_en' => '   ', 'body_tr' => '   ', 'body_en' => '   ',
        ]);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $blankAnn->getStatusCode());

        $storeAnn = $this->post('/en/admin/announcements/create', [
            'page_scope' => 'all', 'variant' => 'primary', 'placement' => 'both', 'status' => 'active',
            'title_tr' => 'Kampus Duyurusu', 'title_en' => '', 'body_tr' => 'Sadece Turkce girilen duyuru metni', 'body_en' => '',
            'badge_tr' => 'DUYURU', 'badge_en' => '', 'cta_label_tr' => 'Detay', 'cta_label_en' => '', 'cta_url_tr' => '/tr/itiraflar', 'cta_url_en' => '',
        ]);
        self::assertSame(HttpStatus::CREATED->value, $storeAnn->getStatusCode());
        $annPayload = json_decode((string) $storeAnn->getBody(), true);
        $createdAnnId = (int) ($annPayload['announcement']['id'] ?? ($annPayload['data']['announcement']['id'] ?? 1));
        $annAfterHtml = (string) $this->get('/en/admin/announcements')->getBody();
        self::assertStringContainsString('Kampus Duyurusu', $annAfterHtml);

        $storePoll = $this->post('/en/admin/polls/create', [
            'page_scope' => 'all', 'question_tr' => 'Tek dilli anket sorusu?', 'question_en' => '',
            'option_1_tr' => 'Evet', 'option_1_en' => '', 'option_2_tr' => 'Hayir', 'option_2_en' => '',
        ]);
        self::assertSame(HttpStatus::CREATED->value, $storePoll->getStatusCode());
        $pollHtml = (string) $this->get('/en/admin/polls')->getBody();
        self::assertStringContainsString('Tek dilli anket sorusu?', $pollHtml);

        $storeCat = $this->post('/en/admin/reports/categories', [
            'name_tr' => '', 'name_en' => 'Copyright Violation', 'description_tr' => '',
            'description_en' => 'Unauthorized content reproduction', 'severity' => '4', 'sort_order' => '5',
        ]);
        self::assertSame(HttpStatus::CREATED->value, $storeCat->getStatusCode());
        $trReportHtml = (string) $this->get('/tr/yonetim/raporlar')->getBody();
        self::assertStringContainsString('Copyright Violation', $trReportHtml);

        $disableMultilingual = $this->post('/en/admin/themes/settings', [
            'mode' => 'light', 'accent' => 'crimson', 'font' => 'dynamic', 'nav' => 'header', 'columns' => 'double', 'multilingual_content' => '0',
        ]);
        self::assertSame(HttpStatus::OK->value, $disableMultilingual->getStatusCode());

        $annSingleLangHtml = (string) $this->get('/en/admin/announcements')->getBody();
        self::assertStringNotContainsString('admin-locale-tabs', $annSingleLangHtml);

        $updateAnnSingle = $this->post('/en/admin/announcements/status', [
            'announcement_id' => (string) $createdAnnId, 'status' => 'active', 'placement' => 'both',
            'page_scope' => 'all', 'variant' => 'primary', 'title_tr' => 'Guncel Tek Dilli Baslik', 'body_tr' => 'Guncel Tek Dilli Metin',
        ]);
        self::assertSame(HttpStatus::OK->value, $updateAnnSingle->getStatusCode());
        self::assertStringContainsString('Guncel Tek Dilli Baslik', (string) $this->get('/en/admin/announcements')->getBody());

        $mediaHtml = (string) $this->get('/en/admin/media')->getBody();
        self::assertStringContainsString('data-ui-file-picker', $mediaHtml);
        self::assertStringContainsString('data-ui-file-trigger', $mediaHtml);
        self::assertStringContainsString('data-ui-file-name', $mediaHtml);

        $pbIndexHtml = (string) $this->get('/en/admin/pagebuilder')->getBody();
        self::assertStringContainsString('class="pb-admin-index" data-admin-view-root', $pbIndexHtml);
        self::assertStringContainsString('Appeal &amp; Takedown Page — Official Appeal Form', $pbIndexHtml);
        self::assertStringContainsString('<code class="pb-slot-code">confession.appeal.main</code>', $pbIndexHtml);

        $pbEditorSingleHtml = (string) $this->get('/en/admin/pagebuilder/10')->getBody();
        self::assertStringNotContainsString('admin-locale-tabs', $pbEditorSingleHtml);
        self::assertStringContainsString('pb-single-locale-field', $pbEditorSingleHtml);

        $pbPreviewHtml = (string) $this->get('/en/admin/pagebuilder/10/preview')->getBody();
        self::assertStringContainsString('Appeal &amp; Takedown Page — Official Appeal Form', $pbPreviewHtml);
        self::assertStringContainsString('<code class="pb-slot-code">confession.appeal.main</code>', $pbPreviewHtml);
    }

    public function test_pluggable_appeal_form_fields_can_be_toggled_off_and_still_submit_valid_appeal(): void
    {
        $admin = $this->createAdminUser('appeal_admin@example.com');
        $this->loginAs($admin);

        $fields = [
            'appeal.show_target_type', 'appeal.show_urgency', 'appeal.show_requested_action',
            'appeal.show_applicant_details', 'appeal.show_contact_extras', 'appeal.show_evidence_fields', 'appeal.show_good_faith',
        ];
        foreach ($fields as $fieldKey) {
            $resp = $this->post('/en/admin/confessions/settings', [
                'key_name' => $fieldKey, 'value_text' => '0', 'locale' => '', 'group_key' => 'appeal',
            ]);
            self::assertSame(HttpStatus::OK->value, $resp->getStatusCode());
        }

        $appealPageHtml = (string) $this->get('/en/appeal-removal')->getBody();
        self::assertStringContainsString('type="hidden" name="target_content_type" value="confession"', $appealPageHtml);
        self::assertStringContainsString('type="hidden" name="urgency_level" value="normal"', $appealPageHtml);
        self::assertStringContainsString('type="hidden" name="requested_action" value="full_removal"', $appealPageHtml);
        self::assertStringContainsString('type="hidden" name="good_faith_declared" value="1"', $appealPageHtml);

        $submitAppeal = $this->post('/en/appeal-removal/submit', [
            'confession_ref' => '#ITR-9999',
            'reason' => 'personal_data',
            'contact_email' => 'student@campus.edu.tr',
            'details' => 'Please remove this post as it contains personal information about me.',
            'consent_given' => '1',
        ]);
        self::assertSame(HttpStatus::CREATED->value, $submitAppeal->getStatusCode());
        $payload = json_decode((string) $submitAppeal->getBody(), true);
        self::assertIsArray($payload);
        $nested = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        self::assertNotEmpty($payload['tracking_code'] ?? ($nested['tracking_code'] ?? ''));
    }

    private function get(string $path): ResponseInterface
    {
        $req = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $path)))->withCookieParams(['sid' => $this->session->id()]);

        return $this->kernel->handle($req);
    }

    private function post(string $path, array $body): ResponseInterface
    {
        $req = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody($body);

        return $this->kernel->handle($req);
    }

    private function createAdminUser(string $email): User
    {
        $auth = $this->app->container()->get(AuthServiceInterface::class);
        self::assertInstanceOf(AuthServiceInterface::class, $auth);
        $users = $this->app->container()->get(UserRepositoryInterface::class);
        self::assertInstanceOf(UserRepositoryInterface::class, $users);
        $roles = $this->app->container()->get(RoleRepositoryInterface::class);
        self::assertInstanceOf(RoleRepositoryInterface::class, $roles);
        $perms = $this->app->container()->get(PermissionRepositoryInterface::class);
        self::assertInstanceOf(PermissionRepositoryInterface::class, $perms);

        $user = $users->save(new User([
            UserColumn::NAME->value => 'UX Admin', UserColumn::EMAIL->value => $email,
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE, UserColumn::LOCALE->value => Locale::EN,
        ]));
        $role = $roles->save(new Role([RoleColumn::SLUG->value => 'role_' . md5($email), RoleColumn::NAME_KEY->value => 'Role']));

        $keys = array_merge(
            array_map(static fn(PermissionKey $k): string => $k->value, PermissionKey::cases()),
            array_map(static fn(AnnouncementPermission $k): string => $k->value, AnnouncementPermission::cases()),
            array_map(static fn(PollPermission $k): string => $k->value, PollPermission::cases()),
            array_map(static fn(ReportPermission $k): string => $k->value, ReportPermission::cases()),
            array_map(static fn(MediaPermission $k): string => $k->value, MediaPermission::cases()),
            array_map(static fn(PagebuilderPermission $k): string => $k->value, PagebuilderPermission::cases()),
            array_map(static fn(ConfessionPermission $k): string => $k->value, ConfessionPermission::cases()),
        );

        foreach ($keys as $key) {
            $perm = $perms->findByKey($key) ?? $perms->save(new Permission([PermissionColumn::KEY_NAME->value => $key, PermissionColumn::EXTENSION->value => null]));
            if ($perm->id() !== null && $role->id() !== null) {
                $roles->grantPermission($role->id(), $perm->id());
            }
        }
        if ($user->id() !== null && $role->id() !== null) {
            $users->assignRole($user->id(), $role->id());
        }

        return $user;
    }

    private function loginAs(User $user): void
    {
        $cache = $this->app->container()->get(CacheStoreInterface::class);
        if ($cache instanceof CacheStoreInterface) {
            $cache->setContext('localhost', Locale::EN);
        }
        $this->session->start();
        $this->session->set(SessionKey::USER_ID, $user->id());
        $this->session->set(SessionKey::LAST_ACTIVE_AT, time());
        $this->session->set(SessionKey::CREATED_AT, time());
        $this->csrf->token();
        if ($cache instanceof CacheStoreInterface) {
            $sid = $this->session->id();
            $enSession = $cache->getScoped(CacheKey::SESSION, $sid);
            $cache->setContext('localhost', Locale::TR);
            if (is_array($enSession)) {
                $cache->setScoped(CacheKey::SESSION, $sid, $enSession);
            }
            $cache->setContext('localhost', Locale::EN);
        }
    }
}
