<?php

declare(strict_types=1);

namespace Tests\Feature\Install;

use App\Config\FileConfig;
use App\Contracts\AuthorizerInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\SessionInterface;
use App\Contracts\ThemePreferenceServiceInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\SchemaBuilder;
use App\Entities\BaseEntity;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\PermissionKey;
use App\Enums\SessionKey;
use App\Extensions\ExtensionRegistrar;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;

final class InstallWizardFeatureTest extends TestCase
{
    private Application $app;
    private HttpKernelInterface $kernel;
    private SessionInterface $session;
    private CsrfGuardInterface $csrf;
    private string $lockFile;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $fileConfig = $this->app->container()->get(FileConfig::class);
        self::assertInstanceOf(FileConfig::class, $fileConfig);
        $this->lockFile = $fileConfig->path(FileConfig::STORAGE_CACHE, 'installed.json');
        if (is_file($this->lockFile)) {
            unlink($this->lockFile);
        }

        $conn = $this->app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        BaseEntity::setConnection($conn);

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

    protected function tearDown(): void
    {
        if (is_file($this->lockFile)) {
            unlink($this->lockFile);
        }
    }

    public function test_install_wizard_get_views_render_default_theme_and_customizer_in_en_and_tr(): void
    {
        $trRes = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/tr/kurulum')));
        self::assertSame(HttpStatus::OK->value, $trRes->getStatusCode());
        $trHtml = (string) $trRes->getBody();
        self::assertStringContainsString('data-module="InstallWizard"', $trHtml);
        self::assertStringContainsString('data-dialog-open="themeWidget"', $trHtml);
        self::assertStringContainsString('data-module="ThemeToggle"', $trHtml);
        self::assertStringContainsString('data-install-step-panel="1"', $trHtml);
        self::assertStringContainsString('data-install-step-panel="2"', $trHtml);
        self::assertStringContainsString('data-install-step-panel="3"', $trHtml);
        self::assertStringContainsString('data-install-step-panel="4"', $trHtml);
        self::assertStringContainsString('data-install-step-panel="5"', $trHtml);
        self::assertStringContainsString('ui-input-shell', $trHtml);
        self::assertStringContainsString('ui-select-shell', $trHtml);
        self::assertStringContainsString('ui-check-shell', $trHtml);

        $enRes = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/install')));
        self::assertSame(HttpStatus::OK->value, $enRes->getStatusCode());
        $enHtml = (string) $enRes->getBody();
        self::assertStringContainsString('Platform Installation Wizard', $enHtml);
        self::assertStringContainsString('data-module="InstallWizard"', $enHtml);
    }

    public function test_install_execution_creates_entity_tables_resolves_plugin_dependencies_seeds_and_locks(): void
    {
        $this->session->start();
        $token = $this->csrf->token();
        $sid = $this->session->id();
        $payload = [
            '_csrf' => $token,
            'site_url' => 'https://campus.itirof.test',
            'app_locale' => 'tr',
            'cache_driver' => 'file',
            'db_driver' => 'sqlite',
            'db_host' => '127.0.0.1',
            'db_port' => 3306,
            'db_name' => 'itirof',
            'db_user' => 'itirof_user',
            'db_password' => '',
            'write_env' => false,
            'active_theme' => 'default',
            'admin_theme' => 'admin-default',
            'theme_mode' => 'dark',
            'theme_accent' => 'emerald',
            'theme_font' => 'handwriting',
            'theme_nav' => 'sidebar',
            'theme_columns' => 'triple',
            'admin_name' => 'Kurucu Yonetici',
            'admin_email' => 'founder@itirof.local',
            'admin_password' => 'StrongAdminPass99!',
            'admin_locale' => 'tr',
            'extensions' => ['poll'],
            'seed_database' => true,
        ];

        $res = $this->kernel->handle((new ServerRequest(
            HttpMethod::POST->value,
            new Uri('http://localhost/en/install/run'),
            ['X-CSRF-Token' => $token, 'Accept' => 'application/json'],
            '',
            ['REMOTE_ADDR' => '127.0.0.1'],
        ))->withCookieParams(['sid' => $sid])->withParsedBody($payload));

        self::assertSame(HttpStatus::OK->value, $res->getStatusCode());
        $json = json_decode((string) $res->getBody(), true);
        self::assertIsArray($json);
        self::assertTrue($json['installed'] ?? false);
        self::assertGreaterThanOrEqual(8, $json['tables_created'] ?? 0);
        self::assertSame('founder@itirof.local', $json['admin_email'] ?? '');
        self::assertSame(['menu', 'pagebuilder', 'poll'], $json['attached_extensions'] ?? []);
        self::assertGreaterThan(0, $json['seeded_count'] ?? 0);

        $schema = $this->app->container()->get(SchemaBuilder::class);
        self::assertInstanceOf(SchemaBuilder::class, $schema);
        self::assertTrue($schema->hasTable('users'));
        self::assertTrue($schema->hasTable('roles'));
        self::assertTrue($schema->hasTable('permissions'));
        self::assertTrue($schema->hasTable('menus'));
        self::assertTrue($schema->hasTable('pb_layouts'));
        self::assertTrue($schema->hasTable('pl_polls'));

        $registrar = $this->app->container()->get(ExtensionRegistrar::class);
        self::assertInstanceOf(ExtensionRegistrar::class, $registrar);
        self::assertTrue($registrar->isAttached('menu'));
        self::assertTrue($registrar->isAttached('pagebuilder'));
        self::assertTrue($registrar->isAttached('poll'));

        $users = $this->app->container()->get(UserRepositoryInterface::class);
        self::assertInstanceOf(UserRepositoryInterface::class, $users);
        $founder = $users->findByEmail('founder@itirof.local');
        self::assertNotNull($founder);
        self::assertSame('Kurucu Yonetici', $founder->name());

        self::assertTrue(password_verify('StrongAdminPass99!', $founder->passwordHash()));

        $authorizer = $this->app->container()->get(AuthorizerInterface::class);
        self::assertInstanceOf(AuthorizerInterface::class, $authorizer);
        self::assertNotNull($founder->id());
        self::assertTrue($authorizer->can($founder->id(), PermissionKey::ADMIN_ACCESS));
        self::assertTrue($authorizer->can($founder->id(), PermissionKey::EXTENSION_MANAGE));

        $themePrefs = $this->app->container()->get(ThemePreferenceServiceInterface::class);
        self::assertInstanceOf(ThemePreferenceServiceInterface::class, $themePrefs);
        $defaults = $themePrefs->defaults();
        self::assertSame('dark', $defaults['mode']);
        self::assertSame('emerald', $defaults['accent']);
        self::assertSame('handwriting', $defaults['font']);
        self::assertSame('sidebar', $defaults['nav']);
        self::assertSame('triple', $defaults['columns']);

        $this->session->start();
        $token = $this->csrf->token();
        $sid = $this->session->id();
        $payload['_csrf'] = $token;

        $lockedRes = $this->kernel->handle((new ServerRequest(
            HttpMethod::POST->value,
            new Uri('http://localhost/en/install/run'),
            ['X-CSRF-Token' => $token, 'Accept' => 'application/json'],
            '',
            ['REMOTE_ADDR' => '127.0.0.1'],
        ))->withCookieParams(['sid' => $sid])->withParsedBody($payload));
        self::assertSame(HttpStatus::FORBIDDEN->value, $lockedRes->getStatusCode());

        $cache = $this->app->container()->get(\App\Contracts\CacheStoreInterface::class);
        if ($cache instanceof \App\Contracts\CacheStoreInterface) {
            $cache->setContext('localhost', \App\Enums\Locale::TR);
        }
        $this->session->start();
        $this->session->set(SessionKey::USER_ID, $founder->id());
        $this->session->set(SessionKey::LAST_ACTIVE_AT, time());
        $this->session->set(SessionKey::CREATED_AT, time());
        $trToken = $this->csrf->token();
        $trSid = $this->session->id();
        $payload['_csrf'] = $trToken;

        $htmlRedirectRes = $this->kernel->handle((new ServerRequest(
            HttpMethod::POST->value,
            new Uri('http://localhost/tr/kurulum/calistir'),
            ['X-CSRF-Token' => $trToken, 'Accept' => 'text/html'],
            '',
            ['REMOTE_ADDR' => '127.0.0.1'],
        ))->withCookieParams(['sid' => $trSid])->withParsedBody($payload));
        self::assertSame(HttpStatus::FOUND->value, $htmlRedirectRes->getStatusCode());
        self::assertSame('/tr/kurulum', $htmlRedirectRes->getHeaderLine('Location'));
    }

    public function test_install_post_enforces_csrf_and_validation_guards(): void
    {
        $noCsrf = $this->kernel->handle((new ServerRequest(
            HttpMethod::POST->value,
            new Uri('http://localhost/en/install/run'),
            ['Accept' => 'application/json'],
        ))->withParsedBody(['admin_email' => 'admin@itirof.local']));
        self::assertSame(HttpStatus::FORBIDDEN->value, $noCsrf->getStatusCode());

        $this->session->start();
        $token = $this->csrf->token();
        $sid = $this->session->id();
        $invalid = $this->kernel->handle((new ServerRequest(
            HttpMethod::POST->value,
            new Uri('http://localhost/en/install/run'),
            ['X-CSRF-Token' => $token, 'Accept' => 'application/json'],
        ))->withCookieParams(['sid' => $sid])->withParsedBody(['_csrf' => $token, 'admin_email' => 'not-an-email', 'unknown_field' => '1']));
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $invalid->getStatusCode());
    }
}
