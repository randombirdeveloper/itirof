<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\ExtensionRepositoryInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Database\SchemaBuilder;
use App\Entities\ExtensionRecord;
use App\Entities\Permission;
use App\Enums\ExtensionColumn;
use App\Enums\ExtensionStatus;
use App\Enums\LangKey;
use App\Enums\PermissionColumn;
use App\Enums\SecurityEvent;
use App\Exceptions\ExtensionException;
use App\Hooks\HookDispatcher;
use App\Http\MiddlewareRegistry;
use App\Http\Routing\Router;
use App\I18n\Translator;
use App\Kernel\Container;
use App\Repositories\ExtensionRepository;
use App\Repositories\PermissionRepository;
use App\Services\AuditLogger;
use App\View\TwigRenderer;

final class ExtensionManager
{
    private array $registeredAutoloaders = [];
    private array $activeProviders = [];

    public function __construct(
        private readonly ContainerInterface $container = new Container(),
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly FileLoaderInterface $fileLoader = new FileLoader(),
        private readonly ManifestValidator $validator = new ManifestValidator(),
        private readonly ExtensionRepositoryInterface $extensions = new ExtensionRepository(),
        private readonly PermissionRepositoryInterface $permissions = new PermissionRepository(),
        private readonly HookDispatcherInterface $hooks = new HookDispatcher(),
        private readonly RouterInterface $router = new Router(),
        private readonly MiddlewareRegistry $middleware = new MiddlewareRegistry(autoScan: false),
        private readonly TwigRenderer $twig = new TwigRenderer(),
        private readonly TranslatorInterface $translator = new Translator(),
        private readonly AuditLoggerInterface $audit = new AuditLogger(),
        private readonly ?MigrationRunner $migrationRunner = null,
    ) {}

    public function loadManifest(string $slug): array
    {
        if (preg_match('/^[a-z0-9_-]+$/', $slug) !== 1) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['slug' => $slug]);
        }
        $manifest = $this->fileLoader->loadJson($this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/extension.json'));
        $this->validator->validateExtension($manifest);

        return $manifest;
    }

    public function install(string $slug): ExtensionRecord
    {
        $manifest = $this->loadManifest($slug);
        $name = $this->strField($manifest, 'name', $slug);
        $version = $this->strField($manifest, 'version', '1.0.0');

        $this->assertDependenciesSatisfied($manifest);
        $this->runMigrations($slug, $manifest, rollback: false);
        $this->syncPermissions($name, $manifest);

        $existing = $this->extensions->findByName($name);
        if ($existing !== null) {
            $existing->set(ExtensionColumn::EXTENSION_VERSION, $version);
            $existing->set(ExtensionColumn::STATUS, ExtensionStatus::INSTALLED);
            $record = $this->extensions->save($existing);
        } else {
            $record = $this->extensions->save(new ExtensionRecord([
                ExtensionColumn::NAME->value => $name,
                ExtensionColumn::EXTENSION_VERSION->value => $version,
                ExtensionColumn::STATUS->value => ExtensionStatus::INSTALLED->value,
            ]));
        }

        $this->audit->record(SecurityEvent::EXTENSION_CHANGED, null, ['extension' => $name, 'action' => 'install']);

        return $record;
    }

    public function attach(string $slug): ExtensionRecord
    {
        $manifest = $this->loadManifest($slug);
        $name = $this->strField($manifest, 'name', $slug);
        $namespace = $this->strField($manifest, 'namespace');
        $providerClass = $this->strField($manifest, 'provider');
        $record = $this->requireRecord($name);

        $this->registerAutoloader($slug, $namespace);

        $transDir = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/' . $this->strField($manifest, 'translations', 'resources/lang'));
        if (is_dir($transDir)) {
            $this->translator->registerNamespace($name, $transDir);
        }

        $viewsDir = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/' . $this->strField($manifest, 'views', 'resources/views'));
        if (is_dir($viewsDir)) {
            $this->twig->addPath($viewsDir);
        }

        foreach (is_array($manifest['middleware'] ?? null) ? $manifest['middleware'] : [] as $mwClass) {
            if (is_string($mwClass)) {
                $this->middleware->registerClass($mwClass, $namespace);
            }
        }

        $this->registerManifestHooks($manifest, $namespace);

        if ($providerClass !== '' && class_exists($providerClass)) {
            $provider = $this->container->get($providerClass);
            if ($provider instanceof ExtensionProviderInterface) {
                $provider->register($this->container);
                $provider->boot($this->container, $this->hooks);
                $this->activeProviders[$slug] = $provider;
            }
        }

        $record->set(ExtensionColumn::STATUS, ExtensionStatus::ATTACHED);
        $saved = $this->extensions->save($record);
        $this->audit->record(SecurityEvent::EXTENSION_CHANGED, null, ['extension' => $name, 'action' => 'attach']);

        return $saved;
    }

    public function detach(string $slug): ExtensionRecord
    {
        $manifest = $this->loadManifest($slug);
        $name = $this->strField($manifest, 'name', $slug);
        $namespace = $this->strField($manifest, 'namespace');
        $record = $this->requireRecord($name);

        $provider = $this->activeProviders[$slug] ?? null;
        if ($provider instanceof ExtensionProviderInterface) {
            $provider->detach($this->container, $this->hooks);
            unset($this->activeProviders[$slug]);
        }

        $this->hooks->removeByExtension($namespace);
        $this->middleware->removeByExtension($namespace);
        $this->router->removeByExtension($namespace);

        $viewsDir = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/' . $this->strField($manifest, 'views', 'resources/views'));
        $this->twig->removePath($viewsDir);
        $this->translator->unregisterNamespace($name);

        $record->set(ExtensionColumn::STATUS, ExtensionStatus::DETACHED);
        $saved = $this->extensions->save($record);
        $this->audit->record(SecurityEvent::EXTENSION_CHANGED, null, ['extension' => $name, 'action' => 'detach']);

        return $saved;
    }

    public function uninstall(string $slug): void
    {
        $manifest = $this->loadManifest($slug);
        $name = $this->strField($manifest, 'name', $slug);
        $record = $this->extensions->findByName($name);
        if ($record !== null && $record->status() === ExtensionStatus::ATTACHED) {
            $this->detach($slug);
        }

        $this->runMigrations($slug, $manifest, rollback: true);
        $this->permissions->deleteByExtension($name);
        $this->extensions->deleteByName($name);
        $this->audit->record(SecurityEvent::EXTENSION_CHANGED, null, ['extension' => $name, 'action' => 'uninstall']);
    }

    public function update(string $slug): ExtensionRecord
    {
        $manifest = $this->loadManifest($slug);
        $name = $this->strField($manifest, 'name', $slug);
        $record = $this->requireRecord($name);

        $this->runMigrations($slug, $manifest, rollback: false);
        $this->syncPermissions($name, $manifest);
        $record->set(ExtensionColumn::EXTENSION_VERSION, $this->strField($manifest, 'version', '1.0.0'));

        return $this->extensions->save($record);
    }

    private function requireRecord(string $name): ExtensionRecord
    {
        return $this->extensions->findByName($name)
            ?? throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['extension' => $name]);
    }

    private function strField(array $manifest, string $key, string $default = ''): string
    {
        return is_string($manifest[$key] ?? null) ? $manifest[$key] : $default;
    }

    private function assertDependenciesSatisfied(array $manifest): void
    {
        $deps = is_array($manifest['dependencies'] ?? null) ? $manifest['dependencies'] : [];
        foreach (array_keys($deps) as $depName) {
            if (is_string($depName) && $this->extensions->findByName($depName) === null) {
                throw new ExtensionException(LangKey::ERROR_EXTENSION_DEPENDENCY, parameters: ['dependency' => $depName]);
            }
        }
    }

    private function syncPermissions(string $extensionName, array $manifest): void
    {
        foreach (is_array($manifest['permissions'] ?? null) ? $manifest['permissions'] : [] as $permKey) {
            if (is_string($permKey) && $permKey !== '' && $this->permissions->findByKey($permKey) === null) {
                $this->permissions->save(new Permission([
                    PermissionColumn::KEY_NAME->value => $permKey,
                    PermissionColumn::EXTENSION->value => $extensionName,
                ]));
            }
        }
    }

    private function registerManifestHooks(array $manifest, string $namespace): void
    {
        $hooks = is_array($manifest['hooks'] ?? null) ? $manifest['hooks'] : [];
        foreach (['actions' => true, 'filters' => false] as $group => $isAction) {
            foreach (is_array($hooks[$group] ?? null) ? $hooks[$group] : [] as $hookName => $listeners) {
                if (!is_string($hookName) || !is_array($listeners)) {
                    continue;
                }
                foreach ($listeners as $listenerClass) {
                    if (is_string($listenerClass)) {
                        $isAction
                            ? $this->hooks->addAction($hookName, $listenerClass, 50, $namespace)
                            : $this->hooks->addFilter($hookName, $listenerClass, 50, $namespace);
                    }
                }
            }
        }
    }

    private function registerAutoloader(string $slug, string $namespace): void
    {
        if ($namespace === '' || isset($this->registeredAutoloaders[$namespace])) {
            return;
        }
        $srcDir = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/src');
        $prefix = rtrim($namespace, '\\') . '\\';
        $loader = $this->fileLoader;
        spl_autoload_register(static function (string $class) use ($prefix, $srcDir, $loader): void {
            if (str_starts_with($class, $prefix)) {
                $file = $srcDir . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if ($loader->exists($file)) {
                    $loader->loadPhpValue($file);
                }
            }
        });
        $this->registeredAutoloaders[$namespace] = true;
    }

    private function runMigrations(string $slug, array $manifest, bool $rollback): void
    {
        $rel = $this->strField($manifest, 'migrations');
        $dir = $rel !== '' ? $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/' . $rel) : '';
        if ($dir !== '' && is_dir($dir)) {
            $runner = $this->migrations();
            $rollback ? $runner->rollback($dir) : $runner->migrate($dir);
        }
    }

    private function migrations(): MigrationRunner
    {
        if ($this->migrationRunner !== null) {
            return $this->migrationRunner;
        }
        $runner = $this->container->has(MigrationRunner::class) ? $this->container->get(MigrationRunner::class) : null;
        if ($runner instanceof MigrationRunner) {
            return $runner;
        }
        $conn = new ConnectionManager();

        return new MigrationRunner($conn, new SchemaBuilder($conn));
    }
}
