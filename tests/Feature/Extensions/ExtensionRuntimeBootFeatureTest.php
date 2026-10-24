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
    private ?string $previousActiveTheme = null;
    private string $sqlitePath = '';
    private string $tempExtDir = '';
    private string $tempThemeDir = '';

    protected function setUp(): void
    {
        $fc = new FileConfig();
        $this->sqlitePath = $fc->path(FileConfig::STORAGE_CACHE, 'runtime_boot_test_' . bin2hex(random_bytes(4)) . '.sqlite');
        $this->tempExtDir = $fc->path(FileConfig::EXTENSIONS, 'failing_runtime_ext');
        $this->tempThemeDir = $fc->path(FileConfig::THEMES, 'child_runtime_theme');

        $current = $_ENV['DB_NAME'] ?? null;
        $this->previousDbName = is_string($current) ? $current : null;

        $currentTheme = $_ENV['VIEW_ACTIVE_THEME'] ?? null;
        $this->previousActiveTheme = is_string($currentTheme) ? $currentTheme : null;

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
        if ($this->previousActiveTheme !== null) {
            $_ENV['VIEW_ACTIVE_THEME'] = $this->previousActiveTheme;
            $_SERVER['VIEW_ACTIVE_THEME'] = $this->previousActiveTheme;
            putenv('VIEW_ACTIVE_THEME=' . $this->previousActiveTheme);
        } else {
            unset($_ENV['VIEW_ACTIVE_THEME'], $_SERVER['VIEW_ACTIVE_THEME']);
            putenv('VIEW_ACTIVE_THEME');
        }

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
        $this->removeDirectory($this->tempThemeDir);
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

    public function test_child_theme_activates_at_boot_overrides_parent_view_and_resolves_theme_translations(): void
    {
        $this->createChildThemeFixture();

        $_ENV['VIEW_ACTIVE_THEME'] = 'child_runtime_theme';
        $_SERVER['VIEW_ACTIVE_THEME'] = 'child_runtime_theme';
        putenv('VIEW_ACTIVE_THEME=child_runtime_theme');

        $app = new Application(new Container());
        $enResponse = $app->handle(new ServerRequest('GET', new Uri('http://localhost/en/home')));

        self::assertSame(HttpStatus::OK->value, $enResponse->getStatusCode());
        $enHtml = (string) $enResponse->getBody();
        self::assertStringContainsString('class="theme-default"', $enHtml);
        self::assertStringContainsString('child-theme-override-marker', $enHtml);
        self::assertStringContainsString('Child Theme Hero Banner', $enHtml);

        $trResponse = $app->handle(new ServerRequest('GET', new Uri('http://localhost/tr/anasayfa')));
        self::assertSame(HttpStatus::OK->value, $trResponse->getStatusCode());
        $trHtml = (string) $trResponse->getBody();
        self::assertStringContainsString('Alt Tema Kahraman Başlığı', $trHtml);
    }

    private function createChildThemeFixture(): void
    {
        $viewsDir = $this->tempThemeDir . '/views';
        $enDir = $this->tempThemeDir . '/resources/lang/en';
        $trDir = $this->tempThemeDir . '/resources/lang/tr';

        foreach ([$viewsDir, $enDir, $trDir] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0o755, true);
            }
        }

        $manifest = [
            'name' => 'vendor/child-runtime-theme',
            'version' => '1.0.0',
            'type' => 'theme',
            'parent' => 'default',
            'views' => 'views',
            'translations' => 'resources/lang',
            'hooks_provided' => [
                'head.end',
                'body.start',
                'header.before',
                'header.after',
                'main.before',
                'main.after',
                'sidebar.before',
                'sidebar.after',
                'footer.before',
                'footer.after',
                'body.end',
            ],
        ];
        file_put_contents(
            $this->tempThemeDir . '/theme.json',
            (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        );

        $homeTwig = <<<'TWIG'
{% extends 'layout.twig' %}

{% block content %}
<section class="child-theme-override-marker">
    <h1>{{ t('theme.child.banner') }}</h1>
</section>
{% endblock %}
TWIG;
        file_put_contents($viewsDir . '/home.twig', $homeTwig . "\n");

        $enLang = "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n    'theme.child.banner' => 'Child Theme Hero Banner',\n];\n";
        $trLang = "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n    'theme.child.banner' => 'Alt Tema Kahraman Başlığı',\n];\n";
        file_put_contents($enDir . '/theme.php', $enLang);
        file_put_contents($trDir . '/theme.php', $trLang);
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
