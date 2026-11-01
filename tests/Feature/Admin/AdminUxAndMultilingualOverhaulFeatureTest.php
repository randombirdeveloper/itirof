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
use Extensions\Menu\Enums\MenuPermission;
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
        $c = $this->app->container();
        $cache = $c->get(CacheStoreInterface::class);
        if ($cache instanceof CacheStoreInterface) {
            $cache->clear();
        }

        $conn = $c->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        BaseEntity::setConnection($conn);

        $runner = $c->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $coreMigrations = FileConfig::resolve(FileConfig::MIGRATIONS);
        if ($conn->driver() !== 'sqlite') {
            $runner->rollback($coreMigrations);
        }
        $runner->migrate($coreMigrations);

        $extManager = $c->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $extManager);
        foreach (['menu', 'pagebuilder', 'confession', 'announcement', 'poll', 'report', 'media'] as $slug) {
            $extManager->install($slug);
            $extManager->attach($slug);
        }

        $seeder = $c->get(ConfessionDatabaseSeeder::class);
        self::assertInstanceOf(ConfessionDatabaseSeeder::class, $seeder);
        $seeder->run();

        $kernel = $c->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);
        $this->kernel = $kernel;
        $session = $c->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $this->session = $session;
        $csrf = $c->get(CsrfGuardInterface::class);
        self::assertInstanceOf(CsrfGuardInterface::class, $csrf);
        $this->csrf = $csrf;
    }

    public function test_multilingual_content_setting_automatic_locale_fallback_and_admin_ux_components(): void
    {
        $this->loginAs($this->createAdminUser('ux_admin@example.com'));
        $themesHtml = (string) $this->get('/en/admin/themes')->getBody();
        self::assertStringContainsString('name="multilingual_content"', $themesHtml);
        self::assertStringContainsString('data-sweet-confirm-modal', $themesHtml);
        self::assertStringContainsString('data-admin-view-root="themes"', $themesHtml);
        self::assertStringContainsString('Frontend', $themesHtml);

        $annPageHtml = (string) $this->get('/en/admin/announcements')->getBody();
        self::assertStringContainsString('admin-locale-tabs', $annPageHtml);
        self::assertStringContainsString('data-tab-target="tr"', $annPageHtml);
        self::assertStringNotContainsString('data-tab-trigger=', $annPageHtml);
        self::assertStringContainsString('data-admin-view-root="announcement"', $annPageHtml);
        self::assertStringContainsString('data-admin-view-panel="edit"', $annPageHtml);

        $blankAnn = $this->post('/en/admin/announcements/create', ['page_scope' => 'all', 'variant' => 'primary', 'placement' => 'both', 'status' => 'active', 'title_tr' => '   ', 'title_en' => '   ', 'body_tr' => '   ', 'body_en' => '   ']);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $blankAnn->getStatusCode());

        $storeAnn = $this->post('/en/admin/announcements/create', ['page_scope' => 'all', 'variant' => 'primary', 'placement' => 'both', 'status' => 'active', 'title_tr' => 'Kampus Duyurusu', 'title_en' => '', 'body_tr' => 'Sadece Turkce girilen duyuru metni', 'body_en' => '', 'badge_tr' => '', 'badge_en' => '', 'cta_label_tr' => 'Detay', 'cta_label_en' => '', 'cta_url_tr' => '/tr/itiraflar', 'cta_url_en' => '']);
        self::assertSame(HttpStatus::CREATED->value, $storeAnn->getStatusCode());
        $createdAnnId = $this->extractCreatedId($storeAnn, 'announcement');
        $annAfterHtml = (string) $this->get('/en/admin/announcements')->getBody();
        self::assertStringContainsString('Kampus Duyurusu', $annAfterHtml);
        self::assertStringContainsString('data-admin-edit-open="announcement-' . $createdAnnId . '"', $annAfterHtml);
        self::assertStringContainsString('data-admin-edit-card="announcement-' . $createdAnnId . '"', $annAfterHtml);
        self::assertStringNotContainsString('primary / both / all', $annAfterHtml);

        $storePoll = $this->post('/en/admin/polls/create', ['page_scope' => 'all', 'question_tr' => 'Tek dilli anket sorusu?', 'question_en' => '', 'option_1_tr' => 'Evet', 'option_1_en' => '', 'option_2_tr' => 'Hayir', 'option_2_en' => '']);
        self::assertSame(HttpStatus::CREATED->value, $storePoll->getStatusCode());
        $createdPollId = $this->extractCreatedId($storePoll, 'poll');
        $pollHtml = (string) $this->get('/en/admin/polls')->getBody();
        self::assertStringContainsString('Tek dilli anket sorusu?', $pollHtml);
        self::assertStringContainsString('data-admin-edit-card="poll-' . $createdPollId . '"', $pollHtml);
        self::assertStringNotContainsString('both / all', $pollHtml);

        $updatePollOpts = $this->post('/en/admin/polls/status', ['poll_id' => (string) $createdPollId, 'status' => 'active', 'placement' => 'both', 'page_scope' => 'all', 'question_tr' => 'Guncel Anket Sorusu?', 'option_1_tr' => 'Kesinlikle Evet', 'option_2_tr' => 'Kesinlikle Hayir']);
        self::assertSame(HttpStatus::OK->value, $updatePollOpts->getStatusCode());
        self::assertStringContainsString('Kesinlikle Evet', (string) $this->get('/en/admin/polls')->getBody());

        $storeCat = $this->post('/en/admin/reports/categories', ['name_tr' => '', 'name_en' => 'Copyright Violation', 'description_tr' => '', 'description_en' => 'Unauthorized content reproduction', 'severity' => '4', 'sort_order' => '5']);
        self::assertSame(HttpStatus::CREATED->value, $storeCat->getStatusCode());
        $trReportHtml = (string) $this->get('/tr/yonetim/raporlar')->getBody();
        self::assertStringContainsString('Copyright Violation', $trReportHtml);
        self::assertStringContainsString('data-admin-view-panel="edit"', $trReportHtml);

        $disableMultilingual = $this->post('/en/admin/themes/settings', ['mode' => 'light', 'accent' => 'crimson', 'font' => 'dynamic', 'nav' => 'header', 'columns' => 'double', 'multilingual_content' => '0']);
        self::assertSame(HttpStatus::OK->value, $disableMultilingual->getStatusCode());

        $annSingleLangHtml = (string) $this->get('/en/admin/announcements')->getBody();
        self::assertStringNotContainsString('admin-locale-tabs', $annSingleLangHtml);
        self::assertStringNotContainsString('Title (TR)', $annSingleLangHtml);
        self::assertStringContainsString('placeholder="ANNOUNCEMENT"', $annSingleLangHtml);
        $pollSingleLangHtml = (string) $this->get('/en/admin/polls')->getBody();
        self::assertStringNotContainsString('Question (TR)', $pollSingleLangHtml);
        self::assertStringContainsString('placeholder="COMMUNITY POLL"', $pollSingleLangHtml);
        self::assertStringNotContainsString('Category name (TR)', (string) $this->get('/en/admin/reports')->getBody());

        $updateAnnSingle = $this->post('/en/admin/announcements/status', ['announcement_id' => (string) $createdAnnId, 'status' => 'active', 'placement' => 'both', 'page_scope' => 'all', 'variant' => 'primary', 'title_tr' => 'Guncel Tek Dilli Baslik', 'body_tr' => 'Guncel Tek Dilli Metin']);
        self::assertSame(HttpStatus::OK->value, $updateAnnSingle->getStatusCode());
        self::assertStringContainsString('Guncel Tek Dilli Baslik', (string) $this->get('/en/admin/announcements')->getBody());

        $mediaHtml = (string) $this->get('/en/admin/media')->getBody();
        self::assertStringContainsString('data-ui-file-picker', $mediaHtml);
        self::assertStringContainsString('data-admin-view-panel="edit"', $mediaHtml);
        self::assertStringNotContainsString('Alt text (TR)', $mediaHtml);
        self::assertStringContainsString('pb-slot-code', (string) $this->get('/en/admin/menus')->getBody());
        $menuEditHtml = (string) $this->get('/en/admin/menus/1')->getBody();
        self::assertStringContainsString('Main Header Navigation', $menuEditHtml);
        self::assertStringContainsString('<code class="pb-slot-code">header-main</code>', $menuEditHtml);

        $pbIndexHtml = (string) $this->get('/en/admin/pagebuilder')->getBody();
        self::assertStringContainsString('class="pb-admin-index" data-admin-view-root', $pbIndexHtml);
        self::assertStringContainsString('Appeal &amp; Takedown Page — Official Appeal Form', $pbIndexHtml);
        self::assertStringContainsString('<code class="pb-slot-code">confession.appeal.main</code>', $pbIndexHtml);

        $pbEditorSingleHtml = (string) $this->get('/en/admin/pagebuilder/10')->getBody();
        self::assertStringNotContainsString('admin-locale-tabs', $pbEditorSingleHtml);
        self::assertStringContainsString('pb-single-locale-field', $pbEditorSingleHtml);
        self::assertStringContainsString('data-palette-component=', $pbEditorSingleHtml);
        self::assertStringContainsString('Save Draft', $pbEditorSingleHtml);

        $dndAddHeading = $this->post('/en/admin/pagebuilder/10/nodes', ['version' => 2, 'type' => 'heading', 'parent' => '', 'index' => 0, 'props' => []]);
        self::assertSame(HttpStatus::CREATED->value, $dndAddHeading->getStatusCode());
        $dndAddButton = $this->post('/en/admin/pagebuilder/10/nodes', ['version' => 3, 'type' => 'button', 'parent' => '', 'index' => 1, 'props' => []]);
        self::assertSame(HttpStatus::CREATED->value, $dndAddButton->getStatusCode());
        $dndAddCard = $this->post('/en/admin/pagebuilder/10/nodes', ['version' => 4, 'type' => 'card', 'parent' => '', 'index' => 2, 'props' => []]);
        self::assertSame(HttpStatus::CREATED->value, $dndAddCard->getStatusCode());
        $dndAddMenu = $this->post('/en/admin/pagebuilder/10/nodes', ['version' => 5, 'type' => 'menu', 'parent' => '', 'index' => 3, 'props' => []]);
        self::assertSame(HttpStatus::CREATED->value, $dndAddMenu->getStatusCode());

        $pbPreviewHtml = (string) $this->get('/en/admin/pagebuilder/10/preview')->getBody();
        self::assertStringContainsString('Appeal &amp; Takedown Page — Official Appeal Form', $pbPreviewHtml);
        self::assertStringContainsString('<code class="pb-slot-code">confession.appeal.main</code>', $pbPreviewHtml);
    }

    public function test_pluggable_appeal_form_fields_can_be_toggled_off_and_still_submit_valid_appeal(): void
    {
        $this->loginAs($this->createAdminUser('appeal_admin@example.com'));
        $confAdminHtml = (string) $this->get('/en/admin/confessions')->getBody();
        self::assertStringContainsString('value="appeal.fields_bundle"', $confAdminHtml);
        self::assertStringContainsString('data-admin-view-panel="edit"', $confAdminHtml);

        $bundleResp = $this->post('/en/admin/confessions/settings', ['key_name' => 'appeal.fields_bundle', 'value_text' => '1', 'locale' => '', 'group_key' => 'appeal']);
        self::assertSame(HttpStatus::OK->value, $bundleResp->getStatusCode());

        $appealPageHtml = (string) $this->get('/en/appeal-removal')->getBody();
        self::assertStringContainsString('type="hidden" name="target_content_type" value="confession"', $appealPageHtml);
        self::assertStringContainsString('type="hidden" name="urgency_level" value="normal"', $appealPageHtml);
        self::assertStringContainsString('type="hidden" name="requested_action" value="full_removal"', $appealPageHtml);
        self::assertStringContainsString('type="hidden" name="good_faith_declared" value="1"', $appealPageHtml);

        $submitAppeal = $this->post('/en/appeal-removal/submit', ['confession_ref' => '#ITR-9999', 'reason' => 'personal_data', 'contact_email' => 'student@campus.edu.tr', 'details' => 'Please remove this post as it contains personal information about me.', 'consent_given' => '1']);
        self::assertSame(HttpStatus::CREATED->value, $submitAppeal->getStatusCode());
        $payload = json_decode((string) $submitAppeal->getBody(), true);
        self::assertIsArray($payload);
        $nested = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        self::assertNotEmpty($payload['tracking_code'] ?? ($nested['tracking_code'] ?? ''));

        $confAdminAfterAppeal = (string) $this->get('/en/admin/confessions')->getBody();
        self::assertStringContainsString('Personal Data / Name or Phone Exposure (KVKK)', $confAdminAfterAppeal);
        self::assertStringNotContainsString('>personal_data<', $confAdminAfterAppeal);
    }

    private function get(string $path): ResponseInterface
    {
        return $this->kernel->handle((new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $path)))->withCookieParams(['sid' => $this->session->id()]));
    }

    private function post(string $path, array $body): ResponseInterface
    {
        return $this->kernel->handle((new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost' . $path)))->withCookieParams(['sid' => $this->session->id()])->withHeader('X-CSRF-Token', $this->csrf->token())->withParsedBody($body));
    }

    private function extractCreatedId(ResponseInterface $resp, string $key): int
    {
        $payload = json_decode((string) $resp->getBody(), true);
        if (!is_array($payload)) {
            return 1;
        }
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $entity = is_array($data[$key] ?? null) ? $data[$key] : [];
        $id = $entity['id'] ?? 1;

        return is_numeric($id) ? (int) $id : 1;
    }

    private function createAdminUser(string $email): User
    {
        $c = $this->app->container();
        $auth = $c->get(AuthServiceInterface::class);
        self::assertInstanceOf(AuthServiceInterface::class, $auth);
        $users = $c->get(UserRepositoryInterface::class);
        self::assertInstanceOf(UserRepositoryInterface::class, $users);
        $roles = $c->get(RoleRepositoryInterface::class);
        self::assertInstanceOf(RoleRepositoryInterface::class, $roles);
        $perms = $c->get(PermissionRepositoryInterface::class);
        self::assertInstanceOf(PermissionRepositoryInterface::class, $perms);

        $user = $users->save(new User([UserColumn::NAME->value => 'UX Admin', UserColumn::EMAIL->value => $email, UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'), UserColumn::STATUS->value => UserStatus::ACTIVE, UserColumn::LOCALE->value => Locale::EN]));
        $role = $roles->save(new Role([RoleColumn::SLUG->value => 'role_' . md5($email), RoleColumn::NAME_KEY->value => 'Role']));
        $enums = [PermissionKey::cases(), AnnouncementPermission::cases(), PollPermission::cases(), ReportPermission::cases(), MediaPermission::cases(), MenuPermission::cases(), PagebuilderPermission::cases(), ConfessionPermission::cases()];
        foreach (array_merge(...$enums) as $case) {
            $perm = $perms->findByKey($case->value) ?? $perms->save(new Permission([PermissionColumn::KEY_NAME->value => $case->value, PermissionColumn::EXTENSION->value => null]));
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
