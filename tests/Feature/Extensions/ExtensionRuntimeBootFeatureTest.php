<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Contracts\ConnectionInterface;
use App\Contracts\ExtensionRepositoryInterface;
use App\Database\MigrationRunner;
use App\Entities\ExtensionRecord;
use App\Enums\ExtensionColumn;
use App\Enums\ExtensionStatus;
use App\Enums\HttpStatus;
use App\Extensions\ExtensionManager;
use App\Extensions\ExtensionRuntime;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use App\Kernel\Container;
use PHPUnit\Framework\TestCase;

final class ExtensionRuntimeBootFeatureTest extends TestCase
{
    private ?string $previousDbName = null;
    private string $sqlitePath = '';
    private string $tempExtDir = '';

    protected function setUp(): void
    {
        $fc = new FileConfig();
        $this->sqlitePath = $fc->path(FileConfig::STORAGE_CACHE, 'runtime_boot_test_' . bin2hex(random_bytes(4)) . '.sqlite');
        $this->tempExtDir = $fc->path(FileConfig::EXTENSIONS, 'failing_runtime_ext');

        $current = $_ENV['DB_NAME'] ?? null;
        $this->previousDbName = is_string($current) ? $current : null;

        $driver = $_ENV['DB_DRIVER'] ?? $_SERVER['DB_DRIVER'] ?? getenv('DB_DRIVER');
        if (!is_string($driver) || $driver === '' || $driver === 'sqlite') {
            $_ENV['DB_NAME'] = $this->sqlitePath;
            $_SERVER['DB_NAME'] = $this->sqlitePath;
            putenv('DB_NAME=' . $this->sqlitePath);
        }

        $setupApp = new Application();
        $setupApp->boot();

        $conn = $setupApp->container()->get(ConnectionInterface::class);
        $runner = $setupApp->container()->get(MigrationRunner::class);
        self::assertInstanceOf(ConnectionInterface::class, $conn);
        self::assertInstanceOf(MigrationRunner::class, $runner);

        if ($conn->driver() !== 'sqlite') {
            $runner->rollback($fc->path(FileConfig::MIGRATIONS));
        }
        $runner->migrate($fc->path(FileConfig::MIGRATIONS));
    }

    protected function tearDown(): void
    {
        try {
            $cleanupApp = new Application();
            $cleanupApp->boot();
            $repo = $cleanupApp->container()->get(ExtensionRepositoryInterface::class);
            if ($repo instanceof ExtensionRepositoryInterface) {
                $repo->deleteByName('vendor/example');
                $repo->deleteByName('vendor/failing_runtime_ext');
            }
        } catch (\Throwable) {
        }

        if ($this->previousDbName !== null) {
            $_ENV['DB_NAME'] = $this->previousDbName;
            $_SERVER['DB_NAME'] = $this->previousDbName;
            putenv('DB_NAME=' . $this->previousDbName);
        } else {
            unset($_ENV['DB_NAME'], $_SERVER['DB_NAME']);
            putenv('DB_NAME');
        }

        if ($this->sqlitePath !== '' && is_file($this->sqlitePath)) {
            unlink($this->sqlitePath);
        }

        $this->removeDirectory($this->tempExtDir);
    }

    public function test_attached_extension_boots_in_fresh_container_and_failing_provider_is_isolated(): void
    {
        $cliApp = new Application(new Container());
        $cliApp->boot();

        $manager = $cliApp->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $manager->install('example');
        $manager->attach('example');

        $this->createFailingExtensionFixture();
        $repo = $cliApp->container()->get(ExtensionRepositoryInterface::class);
        self::assertInstanceOf(ExtensionRepositoryInterface::class, $repo);
        $repo->save(new ExtensionRecord([
            ExtensionColumn::NAME->value => 'vendor/failing_runtime_ext',
            ExtensionColumn::EXTENSION_VERSION->value => '1.0.0',
            ExtensionColumn::STATUS->value => ExtensionStatus::ATTACHED->value,
        ]));

        $webApp = new Application(new Container());
        $response = $webApp->handle(new ServerRequest('GET', new Uri('http://localhost/en/home')));

        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        $html = (string) $response->getBody();
        self::assertStringContainsString('About the Platform', $html);
        self::assertStringContainsString('extension-example-badge', $html);
        self::assertStringContainsString('Example Extension Active', $html);

        $runtime = $webApp->container()->get(ExtensionRuntime::class);
        self::assertInstanceOf(ExtensionRuntime::class, $runtime);
        self::assertSame(ExtensionStatus::ATTACHED, $runtime->status('example'));
        self::assertSame(ExtensionStatus::ATTACHED, $runtime->status('vendor/example'));
        self::assertSame(ExtensionStatus::FAILED, $runtime->status('failing_runtime_ext'));
        self::assertSame(ExtensionStatus::FAILED, $runtime->status('vendor/failing_runtime_ext'));
        self::assertTrue($runtime->isFailed('failing_runtime_ext'));
        self::assertArrayHasKey('vendor/failing_runtime_ext', $runtime->failed());

        $webRepo = $webApp->container()->get(ExtensionRepositoryInterface::class);
        self::assertInstanceOf(ExtensionRepositoryInterface::class, $webRepo);
        $persistedFailing = $webRepo->findByName('vendor/failing_runtime_ext');
        self::assertNotNull($persistedFailing);
        self::assertSame(ExtensionStatus::ATTACHED, $persistedFailing->status());

        $manager->uninstall('example');
    }

    private function createFailingExtensionFixture(): void
    {
        $srcDir = $this->tempExtDir . '/src';
        if (!is_dir($srcDir)) {
            mkdir($srcDir, 0o755, true);
        }

        $manifest = [
            'name' => 'vendor/failing_runtime_ext',
            'version' => '1.0.0',
            'type' => 'extension',
            'namespace' => 'Extensions\\FailingRuntimeExt',
            'provider' => 'Extensions\\FailingRuntimeExt\\FailingRuntimeExtProvider',
            'dependencies' => [],
        ];
        file_put_contents(
            $this->tempExtDir . '/extension.json',
            (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        );

        $providerCode = <<<'PHP'
<?php

declare(strict_types=1);

namespace Extensions\FailingRuntimeExt;

use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use RuntimeException;

final class FailingRuntimeExtProvider implements ExtensionProviderInterface
{
    public function register(ContainerInterface $container): void {}

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        throw new RuntimeException('Failing runtime provider');
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}
}
PHP;
        file_put_contents($srcDir . '/FailingRuntimeExtProvider.php', $providerCode . "\n");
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
