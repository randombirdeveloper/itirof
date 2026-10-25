<?php

declare(strict_types=1);

namespace App\Kernel\Providers;

use App\Assets\AssetLoader;
use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\AdminSidebarRendererInterface;
use App\Contracts\AssetLoaderInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\FormatterInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\LocaleResolverInterface;
use App\Contracts\LocalizedDateInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Contracts\RouterInterface;
use App\Contracts\ServiceProviderInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Controllers\SystemController;
use App\Enums\ConfigKey;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\MiddlewareGroup;
use App\Enums\RouteName;
use App\Extensions\AdminNavigationRegistry;
use App\Extensions\ComponentManifestValidator;
use App\Extensions\ExtensionDependencyGuard;
use App\Extensions\ExtensionManager;
use App\Extensions\ExtensionRegistrar;
use App\Extensions\ExtensionRuntime;
use App\Extensions\ManifestValidator;
use App\Extensions\ThemeComponentRegistry;
use App\Extensions\ThemeManager;
use App\Hooks\HookDispatcher;
use App\Http\Routing\RouteDefinition;
use App\Http\Routing\Router;
use App\I18n\LocaleResolver;
use App\I18n\Translator;
use App\Logging\LoggerFactory;
use App\Support\Formatter;
use App\Support\LocalizedDate;
use App\View\Admin\AdminSidebarRenderer;
use App\View\TwigRenderer;

final class ViewServiceProvider implements ServiceProviderInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->singleton(Translator::class, static function (ContainerInterface $c): Translator {
            $config = $c->get(ConfigInterface::class);
            $fileConfig = $c->get(FileConfig::class);
            $fileLoader = $c->get(FileLoaderInterface::class);
            $loggerFactory = $c->get(LoggerFactoryInterface::class);

            return new Translator(
                $config instanceof ConfigInterface ? $config : new ConfigRepository(),
                $fileConfig instanceof FileConfig ? $fileConfig : new FileConfig(),
                $fileLoader instanceof FileLoaderInterface ? $fileLoader : new FileLoader(),
                $loggerFactory instanceof LoggerFactoryInterface ? $loggerFactory : new LoggerFactory(),
            );
        });
        $container->singleton(TranslatorInterface::class, Translator::class);

        $container->singleton(LocaleResolver::class, static function (ContainerInterface $c): LocaleResolver {
            $config = $c->get(ConfigInterface::class);
            $router = $c->get(Router::class);

            return new LocaleResolver(
                $config instanceof ConfigInterface ? $config : new ConfigRepository(),
                $router instanceof Router ? $router : null,
            );
        });
        $container->singleton(LocaleResolverInterface::class, LocaleResolver::class);

        $container->singleton(LocalizedDate::class);
        $container->singleton(LocalizedDateInterface::class, LocalizedDate::class);

        $container->singleton(Formatter::class);
        $container->singleton(FormatterInterface::class, Formatter::class);

        $container->singleton(HookDispatcher::class);
        $container->singleton(HookDispatcherInterface::class, HookDispatcher::class);

        $container->singleton(AssetLoader::class);
        $container->singleton(AssetLoaderInterface::class, AssetLoader::class);

        $container->singleton(TwigRenderer::class);
        $container->singleton(ViewRendererInterface::class, TwigRenderer::class);

        $container->singleton(AdminNavigationRegistry::class);
        $container->singleton(AdminNavigationRegistryInterface::class, AdminNavigationRegistry::class);
        $container->singleton(AdminSidebarRenderer::class);
        $container->singleton(AdminSidebarRendererInterface::class, AdminSidebarRenderer::class);

        $container->singleton(ComponentManifestValidator::class);
        $container->singleton(ManifestValidator::class);
        $container->singleton(ThemeManager::class);
        $container->singleton(ThemeComponentRegistry::class);
        $container->singleton(ThemeComponentRegistryInterface::class, ThemeComponentRegistry::class);
        $container->singleton(ExtensionRegistrar::class);
        $container->singleton(ExtensionDependencyGuard::class);
        $container->singleton(ExtensionRuntime::class);
        $container->singleton(ExtensionManager::class);
    }

    public function boot(ContainerInterface $container): void
    {
        if ($container->has(TwigRenderer::class)) {
            $twig = $container->get(TwigRenderer::class);
            if ($twig instanceof TwigRenderer) {
                if ($container->has(HookDispatcherInterface::class)) {
                    $hooks = $container->get(HookDispatcherInterface::class);
                    if ($hooks instanceof HookDispatcherInterface) {
                        $twig->setHookRenderer(
                            static fn(string $hook, array $payload = []): string => $hooks->render($hook, $payload),
                        );
                    }
                }
                if ($container->has(AssetLoaderInterface::class)) {
                    $assets = $container->get(AssetLoaderInterface::class);
                    if ($assets instanceof AssetLoaderInterface) {
                        $twig->setAssetResolver(
                            static fn(string $path): string => $assets->url($path),
                        );
                        $twig->setStylesRenderer(
                            static fn(?string $nonce = null): string => $assets->renderStyles($nonce),
                        );
                        $twig->setScriptsRenderer(
                            static fn(?string $nonce = null): string => $assets->renderScripts($nonce),
                        );
                    }
                }
                if ($container->has(AdminSidebarRendererInterface::class)) {
                    $sidebar = $container->get(AdminSidebarRendererInterface::class);
                    if ($sidebar instanceof AdminSidebarRendererInterface) {
                        $twig->setAdminSidebarRenderer(
                            static fn(string $activePage = '', string $state = 'expanded'): string => $sidebar->render($activePage, $state),
                        );
                    }
                }
            }
        }

        if ($container->has(ThemeManager::class)) {
            $themes = $container->get(ThemeManager::class);
            if ($themes instanceof ThemeManager) {
                $config = $container->has(ConfigInterface::class) ? $container->get(ConfigInterface::class) : null;
                $activeTheme = $config instanceof ConfigInterface
                    ? $config->getString(ConfigKey::VIEW_ACTIVE_THEME, 'default')
                    : 'default';
                $adminTheme = $config instanceof ConfigInterface
                    ? $config->getString(ConfigKey::VIEW_ADMIN_THEME, 'admin-default')
                    : 'admin-default';
                $themes->activate($activeTheme);
                $themes->activateAdmin($adminTheme);
            }
        }

        $router = $container->get(RouterInterface::class);
        if (!$router instanceof RouterInterface) {
            return;
        }

        if ($router instanceof Router && $container->has(TranslatorInterface::class)) {
            $translator = $container->get(TranslatorInterface::class);
            if ($translator instanceof TranslatorInterface) {
                $router->setTranslator($translator);
            }
        }

        $router->add(new RouteDefinition(
            name: RouteName::HOME,
            method: HttpMethod::GET,
            slugKey: LangKey::ROUTE_HOME,
            controller: SystemController::class,
            action: 'home',
            group: MiddlewareGroup::WEB,
            localized: true,
        ));
    }
}
