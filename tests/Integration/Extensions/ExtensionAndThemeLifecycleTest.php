<?php

declare(strict_types=1);

namespace Tests\Integration\Extensions;

use App\Contracts\ExtensionRepositoryInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\ExtensionStatus;
use App\Enums\Locale;
use App\Enums\ViewName;
use App\Exceptions\ExtensionException;
use App\Extensions\ExtensionManager;
use App\Extensions\ManifestValidator;
use App\Extensions\ThemeManager;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;

final class ExtensionAndThemeLifecycleTest extends TestCase
{
    private Application $app;
    private ConnectionManager $connection;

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
        if ($this->connection->driver() !== 'sqlite') {
            $runner->rollback(dirname(__DIR__, 3) . '/database/migrations');
        }
        $runner->migrate(dirname(__DIR__, 3) . '/database/migrations');
    }

    public function testManifestValidatorRejectsUnknownKeysTraversalAndTamperedPackages(): void
    {
        $validator = new ManifestValidator();

        $payload = '{"name":"vendor/example","version":"1.0.0"}';
        $key = 'secret-release-signing-key-32bytes';
        $hash = hash('sha256', $payload);
        $sig = hash_hmac('sha256', $payload, $key);

        $validator->verifyPackageIntegrity($payload, $hash, $sig, $key);

        try {
            $validator->verifyPackageIntegrity($payload . ' ', $hash, $sig, $key);
            self::fail('Expected ExtensionException for tampered payload');
        } catch (ExtensionException $e) {
            self::assertSame(422, $e->status->value);
        }

        try {
            $validator->validateExtension([
                'name' => 'vendor/example',
                'version' => '1.0.0',
                'type' => 'extension',
                'namespace' => 'Extensions\\Example',
                'provider' => 'Extensions\\Example\\ExampleProvider',
                'unknown_field' => true,
            ]);
            self::fail('Expected ExtensionException for unknown manifest key');
        } catch (ExtensionException $e) {
            self::assertSame(422, $e->status->value);
        }

        try {
            $validator->validateExtension([
                'name' => 'vendor/example',
                'version' => '1.0.0',
                'type' => 'extension',
                'namespace' => 'Extensions\\Example',
                'provider' => 'Extensions\\Example\\ExampleProvider',
                'views' => '../outside',
            ]);
            self::fail('Expected ExtensionException for path traversal in manifest');
        } catch (ExtensionException $e) {
            self::assertSame(422, $e->status->value);
        }
    }

    public function testThemeActivationAndSampleExtensionInstallAttachDetachUninstallLifecycle(): void
    {
        $themes = $this->app->container()->get(ThemeManager::class);
        self::assertInstanceOf(ThemeManager::class, $themes);

        $themeManifest = $themes->activate('default');
        self::assertSame('vendor/default-theme', $themeManifest['name'] ?? null);
        self::assertSame('default', $themes->activeTheme());

        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);

        $extRepo = $this->app->container()->get(ExtensionRepositoryInterface::class);
        self::assertInstanceOf(ExtensionRepositoryInterface::class, $extRepo);

        $permRepo = $this->app->container()->get(PermissionRepositoryInterface::class);
        self::assertInstanceOf(PermissionRepositoryInterface::class, $permRepo);

        $view = $this->app->container()->get(ViewRendererInterface::class);
        self::assertInstanceOf(ViewRendererInterface::class, $view);

        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);

        $installed = $manager->install('example');
        self::assertSame(ExtensionStatus::INSTALLED, $installed->status());
        self::assertNotNull($permRepo->findByKey('example.view'));
        self::assertNotNull($permRepo->findByKey('example.manage'));

        $attached = $manager->attach('example');
        self::assertSame(ExtensionStatus::ATTACHED, $attached->status());

        $translator->setLocale(Locale::EN);
        $enHtml = $view->render(ViewName::HOME);
        self::assertStringContainsString('extension-example-badge', $enHtml);
        self::assertStringContainsString('Example Extension Active', $enHtml);

        $translator->setLocale(Locale::TR);
        $trHtml = $view->render(ViewName::HOME);
        self::assertStringContainsString('Örnek Eklenti Aktif', $trHtml);

        $detached = $manager->detach('example');
        self::assertSame(ExtensionStatus::DETACHED, $detached->status());

        $translator->setLocale(Locale::EN);
        $afterDetachHtml = $view->render(ViewName::HOME);
        self::assertStringNotContainsString('extension-example-badge', $afterDetachHtml);

        $manager->uninstall('example');
        self::assertNull($extRepo->findByName('vendor/example'));
        self::assertNull($permRepo->findByKey('example.view'));
        self::assertNull($permRepo->findByKey('example.manage'));
    }
}
