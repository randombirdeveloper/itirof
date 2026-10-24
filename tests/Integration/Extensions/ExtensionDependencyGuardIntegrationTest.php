<?php

declare(strict_types=1);

namespace Tests\Integration\Extensions;

use App\Config\FileConfig;
use App\Contracts\ExtensionRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\ExtensionStatus;
use App\Enums\LangKey;
use App\Exceptions\ExtensionException;
use App\Extensions\ExtensionManager;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;

final class ExtensionDependencyGuardIntegrationTest extends TestCase
{
    private Application $app;
    private string $dependentExtDir = '';

    protected function setUp(): void
    {
        $fc = new FileConfig();
        $this->dependentExtDir = $fc->path(FileConfig::EXTENSIONS, 'dependent_ext');
        $this->createDependentExtensionFixture();

        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        BaseEntity::setConnection($conn);

        $runner = $this->app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        if ($conn->driver() !== 'sqlite') {
            $runner->rollback($fc->path(FileConfig::MIGRATIONS));
        }
        $runner->migrate($fc->path(FileConfig::MIGRATIONS));
    }

    protected function tearDown(): void
    {
        try {
            $repo = $this->app->container()->get(ExtensionRepositoryInterface::class);
            if ($repo instanceof ExtensionRepositoryInterface) {
                $repo->deleteByName('vendor/dependent_ext');
                $repo->deleteByName('vendor/example');
            }
        } catch (\Throwable) {
        }

        $this->removeDirectory($this->dependentExtDir);
    }

    public function test_dependency_guard_blocks_install_attach_detach_and_uninstall_when_constraints_violated(): void
    {
        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);

        try {
            $manager->install('dependent_ext');
            self::fail('Expected ExtensionException when installing with missing dependency');
        } catch (ExtensionException $e) {
            self::assertSame(LangKey::ERROR_EXTENSION_DEPENDENCY, $e->langKey);
            self::assertSame('vendor/example', $e->context['dependency'] ?? null);
        }

        $manager->install('example');

        $installedDep = $manager->install('dependent_ext');
        self::assertSame(ExtensionStatus::INSTALLED, $installedDep->status());

        try {
            $manager->attach('dependent_ext');
            self::fail('Expected ExtensionException when attaching with unattached dependency');
        } catch (ExtensionException $e) {
            self::assertSame(LangKey::ERROR_EXTENSION_DEPENDENCY, $e->langKey);
            self::assertSame('vendor/example', $e->context['dependency'] ?? null);
        }

        $manager->attach('example');
        $attachedDep = $manager->attach('dependent_ext');
        self::assertSame(ExtensionStatus::ATTACHED, $attachedDep->status());

        try {
            $manager->detach('example');
            self::fail('Expected ExtensionException when detaching an extension with an attached dependent');
        } catch (ExtensionException $e) {
            self::assertSame(LangKey::ERROR_EXTENSION_DEPENDENCY, $e->langKey);
            self::assertSame('vendor/dependent_ext', $e->context['dependent'] ?? null);
        }

        try {
            $manager->uninstall('example');
            self::fail('Expected ExtensionException when uninstalling an extension with an attached dependent');
        } catch (ExtensionException $e) {
            self::assertSame(LangKey::ERROR_EXTENSION_DEPENDENCY, $e->langKey);
            self::assertSame('vendor/dependent_ext', $e->context['dependent'] ?? null);
        }

        $detachedDep = $manager->detach('dependent_ext');
        self::assertSame(ExtensionStatus::DETACHED, $detachedDep->status());

        $detachedBase = $manager->detach('example');
        self::assertSame(ExtensionStatus::DETACHED, $detachedBase->status());

        $manager->uninstall('dependent_ext');
        $manager->uninstall('example');
    }

    private function createDependentExtensionFixture(): void
    {
        $srcDir = $this->dependentExtDir . '/src';
        if (!is_dir($srcDir)) {
            mkdir($srcDir, 0o755, true);
        }

        $manifest = [
            'name' => 'vendor/dependent_ext',
            'version' => '1.0.0',
            'type' => 'extension',
            'namespace' => 'Extensions\\DependentExt',
            'provider' => 'Extensions\\DependentExt\\DependentExtProvider',
            'dependencies' => [
                'vendor/example' => '^1.0',
            ],
        ];
        file_put_contents(
            $this->dependentExtDir . '/extension.json',
            (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        );

        $providerCode = <<<'PHP'
<?php

declare(strict_types=1);

namespace Extensions\DependentExt;

use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;

final class DependentExtProvider implements ExtensionProviderInterface
{
    public function register(ContainerInterface $container): void {}

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}
}
PHP;
        file_put_contents($srcDir . '/DependentExtProvider.php', $providerCode . "\n");
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $entries = scandir($dir);
        if (!is_array($entries)) {
            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } elseif (is_file($path)) {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
