<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\LangKey;
use App\Exceptions\ExtensionException;
use App\Hooks\HookDispatcher;
use App\Http\MiddlewareRegistry;
use App\Http\Routing\Router;
use App\I18n\Translator;
use App\Kernel\Container;
use App\View\TwigRenderer;

final class ExtensionRegistrar
{
    private array $registeredAutoloaders = [];
    private array $activeProviders = [];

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

    public function attach(string $slug, array $manifest): void
    {
        $name = $this->strField($manifest, 'name', $slug);
        $namespace = $this->strField($manifest, 'namespace');
        $providerClass = $this->strField($manifest, 'provider');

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

        $viewsDir = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/' . $this->strField($manifest, 'views', 'resources/views'));
        $this->twig->removePath($viewsDir);
        $this->translator->unregisterNamespace($name);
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
}
