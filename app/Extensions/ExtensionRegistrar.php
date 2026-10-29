<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Assets\AssetLoader;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\AssetLoaderInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\JobRegistryInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SchedulerInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\LangKey;
use App\Exceptions\ExtensionException;
use App\Hooks\HookDispatcher;
use App\Http\MiddlewareRegistry;
use App\Http\Routing\Router;
use App\I18n\Translator;
use App\Kernel\Container;
use App\Queue\JobRegistry;
use App\Scheduling\Scheduler;
use App\View\TwigRenderer;
use Throwable;

final class ExtensionRegistrar
{
    private array $registeredAutoloaders = [];
    private array $activeProviders = [];
    private array $attached = [];
    private array $manifestCache = [];
    private array $slugCache = [];

    public function __construct(
        private readonly ContainerInterface $container = new Container(),
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly FileLoaderInterface $fileLoader = new FileLoader(),
        private readonly ManifestValidator $validator = new ManifestValidator(),
        private readonly HookDispatcherInterface $hooks = new HookDispatcher(),
        private readonly RouterInterface $router = new Router(),
        private readonly MiddlewareRegistry $middleware = new MiddlewareRegistry(autoScan: false),
        private readonly TwigRenderer $twig = new TwigRenderer(),
        private readonly TranslatorInterface $translator = new Translator(),
        private readonly ThemeComponentRegistryInterface $components = new ThemeComponentRegistry(),
        private readonly AssetLoaderInterface $assets = new AssetLoader(),
        private readonly ComponentManifestValidator $componentValidator = new ComponentManifestValidator(),
        private readonly ?ErrorHandlerInterface $errorHandler = null,
        private readonly AdminNavigationRegistryInterface $adminNavigation = new AdminNavigationRegistry(),
        private readonly JobRegistryInterface $jobs = new JobRegistry(),
        private readonly SchedulerInterface $scheduler = new Scheduler(),
    ) {}

    public function loadManifest(string $slug): array
    {
        if (isset($this->manifestCache[$slug]) && is_array($this->manifestCache[$slug])) {
            return $this->manifestCache[$slug];
        }
        if (preg_match('/^[a-z0-9_-]+$/', $slug) !== 1) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['slug' => $slug]);
        }
        $manifest = $this->fileLoader->loadJson($this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/extension.json'));
        $this->validator->validateExtension($manifest);

        return $this->manifestCache[$slug] = $manifest;
    }

    public function isAttached(string $slug): bool
    {
        return isset($this->attached[$slug]);
    }

    public function resolveSlug(string $nameOrSlug): string
    {
        if (isset($this->slugCache[$nameOrSlug]) && is_string($this->slugCache[$nameOrSlug])) {
            return $this->slugCache[$nameOrSlug];
        }
        if (preg_match('/^[a-z0-9_-]+$/', $nameOrSlug) === 1) {
            $direct = $this->fileConfig->path(FileConfig::EXTENSIONS, $nameOrSlug . '/extension.json');
            if ($this->fileLoader->exists($direct)) {
                return $this->slugCache[$nameOrSlug] = $nameOrSlug;
            }
        }

        if (str_contains($nameOrSlug, '/')) {
            $parts = explode('/', $nameOrSlug);
            $candidate = (string) end($parts);
            if (preg_match('/^[a-z0-9_-]+$/', $candidate) === 1) {
                $path = $this->fileConfig->path(FileConfig::EXTENSIONS, $candidate . '/extension.json');
                if ($this->fileLoader->exists($path)) {
                    return $this->slugCache[$nameOrSlug] = $candidate;
                }
            }
        }

        foreach ($this->discoverManifests() as $slug => $manifest) {
            if (is_string($slug) && is_array($manifest) && ($manifest['name'] ?? null) === $nameOrSlug) {
                return $this->slugCache[$nameOrSlug] = $slug;
            }
        }

        return $this->slugCache[$nameOrSlug] = $nameOrSlug;
    }

    public function discoverManifests(): array
    {
        $extRoot = $this->fileConfig->path(FileConfig::EXTENSIONS);
        $entries = is_dir($extRoot) ? scandir($extRoot) : false;
        if (!is_array($entries)) {
            return [];
        }
        sort($entries);

        $manifests = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || preg_match('/^[a-z0-9_-]+$/', $entry) !== 1 || !is_file($extRoot . '/' . $entry . '/extension.json')) {
                continue;
            }
            try {
                $manifests[$entry] = $this->loadManifest($entry);
            } catch (Throwable $exception) {
                $this->errorHandler?->report($exception);
            }
        }

        return $manifests;
    }

    public function attach(string $slug, array $manifest): void
    {
        if (isset($this->attached[$slug])) {
            return;
        }

        $name = $this->strField($manifest, 'name', $slug);
        $namespace = $this->strField($manifest, 'namespace');
        $providerClass = $this->strField($manifest, 'provider');

        $this->registerAutoloader($slug, $namespace);

        $transDir = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/' . $this->strField($manifest, 'translations', 'resources/lang'));
        $this->translator->registerNamespace($name, $transDir);

        $viewsDir = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/' . $this->strField($manifest, 'views', 'resources/views'));
        $hasViews = is_dir($viewsDir);
        if ($hasViews) {
            $this->twig->addPath($viewsDir);
        }

        foreach (is_array($manifest['middleware'] ?? null) ? $manifest['middleware'] : [] as $mwClass) {
            if (is_string($mwClass)) {
                $this->middleware->registerClass($mwClass, $namespace);
            }
        }

        $this->registerManifestHooks($manifest, $namespace);
        $this->registerManifestAssets($slug, $manifest, $namespace);
        $this->registerManifestComponents($manifest, $namespace, $hasViews ? [$viewsDir] : []);

        if ($providerClass !== '' && class_exists($providerClass)) {
            $provider = $this->container->get($providerClass);
            if ($provider instanceof ExtensionProviderInterface) {
                $provider->register($this->container);
                $provider->boot($this->container, $this->hooks);
                $this->activeProviders[$slug] = $provider;
            }
        }

        $this->attached[$slug] = true;
    }

    public function detach(string $slug, array $manifest): void
    {
        $name = $this->strField($manifest, 'name', $slug);
        $namespace = $this->strField($manifest, 'namespace');

        $provider = $this->activeProviders[$slug] ?? null;
        if ($provider instanceof ExtensionProviderInterface) {
            $provider->detach($this->container, $this->hooks);
            unset($this->activeProviders[$slug]);
        }

        $this->hooks->removeByExtension($namespace);
        $this->middleware->removeByExtension($namespace);
        $this->router->removeByExtension($namespace);
        $this->components->removeByExtension($namespace);
        $this->assets->removeByExtension($namespace);
        $this->adminNavigation->removeByExtension($namespace);
        $this->jobs->removeByExtension($namespace);
        $this->scheduler->removeByExtension($namespace);

        $viewsDir = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/' . $this->strField($manifest, 'views', 'resources/views'));
        $this->twig->removePath($viewsDir);
        $this->translator->unregisterNamespace($name);
        unset($this->attached[$slug]);
    }

    private function strField(array $manifest, string $key, string $default = ''): string
    {
        return is_string($manifest[$key] ?? null) ? $manifest[$key] : $default;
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

    private function registerManifestAssets(string $slug, array $manifest, string $namespace): void
    {
        $assets = is_array($manifest['assets'] ?? null) ? $manifest['assets'] : [];
        $condition = is_string($assets['condition'] ?? null) && $assets['condition'] !== '' ? $assets['condition'] : null;
        $prevStyle = null;
        foreach (is_array($assets['css'] ?? null) ? $assets['css'] : [] as $idx => $cssPath) {
            if (is_string($cssPath) && $cssPath !== '') {
                $handle = 'ext-' . $slug . '-css-' . $idx;
                $this->assets->registerStyle($handle, $cssPath, $prevStyle !== null ? [$prevStyle] : [], condition: $condition, extensionNamespace: $namespace);
                $prevStyle = $handle;
            }
        }
        $prevScript = null;
        foreach (is_array($assets['js'] ?? null) ? $assets['js'] : [] as $idx => $jsPath) {
            if (is_string($jsPath) && $jsPath !== '') {
                $handle = 'ext-' . $slug . '-js-' . $idx;
                $this->assets->registerScript($handle, $jsPath, $prevScript !== null ? [$prevScript] : [], condition: $condition, extensionNamespace: $namespace);
                $prevScript = $handle;
            }
        }
    }

    private function registerManifestComponents(array $manifest, string $namespace, array $viewDirectories): void
    {
        $rawComponents = is_array($manifest['components'] ?? null) ? $manifest['components'] : [];
        if ($rawComponents === []) {
            return;
        }
        $needsKnown = false;
        foreach ($rawComponents as $rc) {
            foreach (is_array($rc) && is_array($rc['accepts'] ?? null) ? $rc['accepts'] : [] as $acc) {
                if ($acc !== '*') {
                    $needsKnown = true;
                }
            }
        }
        $definitions = $this->componentValidator->validateComponents(
            $rawComponents,
            $viewDirectories,
            $this->translator,
            $needsKnown ? array_keys($this->components->all()) : [],
            $namespace,
        );
        foreach ($definitions as $definition) {
            if ($definition instanceof ComponentDefinition) {
                $this->components->registerExtension($namespace, $definition);
            }
        }
    }

    public function registerAutoloader(string $slug, string $namespace): void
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
}
