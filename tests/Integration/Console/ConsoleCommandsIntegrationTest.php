<?php

declare(strict_types=1);

namespace Tests\Integration\Console;

use App\Config\FileConfig;
use App\Console\ConsoleKernel;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;

final class ConsoleCommandsIntegrationTest extends TestCase
{
    private array $cleanupFiles = [];

    private array $cleanupDirs = [];

    protected function tearDown(): void
    {
        foreach ($this->cleanupFiles as $file) {
            if (is_string($file) && is_file($file)) {
                unlink($file);
            }
        }
        foreach ($this->cleanupDirs as $dir) {
            if (is_string($dir)) {
                $this->removeDirectory($dir);
            }
        }
    }

    public function testMigrateSeedCacheClearRouteListAndExtensionLifecycleCommands(): void
    {
        $kernel = $this->createBootedKernel();

        $mig = $kernel->handle(['bin/console', 'migrate']);
        self::assertSame(0, $mig['exitCode']);
        self::assertNotEmpty($mig['output']);

        $seed = $kernel->handle(['bin/console', 'db:seed']);
        self::assertSame(0, $seed['exitCode']);
        self::assertNotEmpty($seed['output']);

        $cache = $kernel->handle(['bin/console', 'cache:clear']);
        self::assertSame(0, $cache['exitCode']);
        self::assertIsString($cache['output']);
        self::assertStringContainsString('cache cleared', strtolower($cache['output']));

        $routes = $kernel->handle(['bin/console', 'route:list']);
        self::assertSame(0, $routes['exitCode']);
        self::assertNotEmpty($routes['output']);

        $fc = new FileConfig();
        $pubDistDir = $fc->path(FileConfig::PUBLIC_ASSETS_DIST);
        $publish = $kernel->handle(['bin/console', 'assets:publish']);
        self::assertSame(0, $publish['exitCode']);
        self::assertFileExists($pubDistDir . '/app.css');
        self::assertFileExists($pubDistDir . '/loader.js');
        self::assertFileExists($pubDistDir . '/modules/ConfirmDelete.js');
        self::assertFileExists($pubDistDir . '/theme.css');
        self::assertFileExists($pubDistDir . '/example.css');

        self::assertSame(0, $kernel->handle(['bin/console', 'extension:install', 'example'])['exitCode']);
        self::assertSame(0, $kernel->handle(['bin/console', 'extension:attach', 'example'])['exitCode']);
        self::assertSame(0, $kernel->handle(['bin/console', 'extension:detach', 'example'])['exitCode']);
        self::assertSame(0, $kernel->handle(['bin/console', 'extension:uninstall', 'example'])['exitCode']);

        $rollback = $kernel->handle(['bin/console', 'migrate:rollback']);
        self::assertSame(0, $rollback['exitCode']);
    }

    public function testOptimizeCacheWarmupAndOptimizeClearCommands(): void
    {
        $kernel = $this->createBootedKernel();
        $fc = new FileConfig();

        $warmup = $kernel->handle(['bin/console', 'cache:warmup']);
        self::assertSame(0, $warmup['exitCode']);
        self::assertFileExists($fc->path(FileConfig::STORAGE_CACHE, 'routes.json'));
        self::assertFileExists($fc->path(FileConfig::STORAGE_CACHE, 'twig_map.json'));
        self::assertFileExists($fc->path(FileConfig::STORAGE_CACHE, 'i18n_catalogs.json'));
        self::assertFileExists($fc->path(FileConfig::STORAGE_CACHE, 'component_manifests.json'));
        self::assertFileExists($fc->path(FileConfig::STORAGE_CACHE, 'asset_digests.json'));

        $clear = $kernel->handle(['bin/console', 'optimize:clear']);
        self::assertSame(0, $clear['exitCode']);
        self::assertFileDoesNotExist($fc->path(FileConfig::STORAGE_CACHE, 'routes.json'));

        $optimize = $kernel->handle(['bin/console', 'optimize']);
        self::assertSame(0, $optimize['exitCode']);
        self::assertFileExists($fc->path(FileConfig::STORAGE_CACHE, 'routes.json'));
    }

    public function testMakeScaffoldingGeneratesCompliantFilesWithZeroComments(): void
    {
        $kernel = $this->createBootedKernel();
        $fc = new FileConfig();

        $entityFile = $fc->path(FileConfig::APP, 'Entities/TempScaffoldRecord.php');
        $serviceFile = $fc->path(FileConfig::APP, 'Services/TempScaffoldService.php');
        $extDir = $fc->path(FileConfig::EXTENSIONS, 'tempscaffold');

        $this->cleanupFiles[] = $entityFile;
        $this->cleanupFiles[] = $serviceFile;
        $this->cleanupDirs[] = $extDir;

        self::assertSame(0, $kernel->handle(['bin/console', 'make:entity', 'TempScaffoldRecord'])['exitCode']);
        self::assertSame(0, $kernel->handle(['bin/console', 'make:service', 'TempScaffoldService'])['exitCode']);
        self::assertSame(0, $kernel->handle(['bin/console', 'make:extension', 'tempscaffold'])['exitCode']);

        self::assertFileExists($entityFile);
        self::assertFileExists($serviceFile);
        self::assertFileExists($extDir . '/extension.json');
        self::assertFileExists($extDir . '/src/TempscaffoldProvider.php');

        foreach ([$entityFile, $serviceFile, $extDir . '/src/TempscaffoldProvider.php'] as $phpFile) {
            $contents = (string) file_get_contents($phpFile);
            self::assertStringContainsString('declare(strict_types=1);', $contents);
            self::assertLessThanOrEqual(300, substr_count($contents, "\n") + 1);
            foreach (token_get_all($contents) as $token) {
                if (is_array($token)) {
                    self::assertNotContains($token[0], [T_COMMENT, T_DOC_COMMENT]);
                }
            }
        }
    }

    private function createBootedKernel(): ConsoleKernel
    {
        $app = new Application();
        $app->boot();

        $kernel = $app->container()->get(ConsoleKernel::class);
        self::assertInstanceOf(ConsoleKernel::class, $kernel);

        return $kernel;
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
