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
use App\Contracts\SeoInterface;
use App\Contracts\ServiceProviderInterface;
use App\Contracts\SiteSettingServiceInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\ThemePreferenceServiceInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Controllers\SystemController;
use App\Enums\AdminNavGroup;
use App\Enums\AdminPageName;
use App\Enums\ConfigKey;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\MiddlewareGroup;
use App\Enums\PermissionKey;
use App\Enums\RouteName;
use App\Extensions\AdminNavigationRegistry;
use App\Extensions\AdminNavItem;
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
use App\Services\Admin\SiteSettingService;
use App\Services\ThemePreferenceService;
use App\Support\Formatter;
use App\Support\LocalizedDate;
use App\View\Admin\AdminSidebarRenderer;
use App\View\NavigationMatcher;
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
        $container->singleton(NavigationMatcher::class);

        $container->singleton(AdminNavigationRegistry::class);
        $container->singleton(AdminNavigationRegistryInterface::class, AdminNavigationRegistry::class);
        $container->singleton(AdminSidebarRenderer::class);
        $container->singleton(AdminSidebarRendererInterface::class, AdminSidebarRenderer::class);

        $container->singleton(ComponentManifestValidator::class);
        $container->singleton(ManifestValidator::class);
        $container->singleton(ThemeManager::class);
        $container->singleton(ThemePreferenceService::class);
        $container->singleton(ThemePreferenceServiceInterface::class, ThemePreferenceService::class);
        $container->singleton(SiteSettingService::class);
        $container->singleton(SiteSettingServiceInterface::class, SiteSettingService::class);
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
                        $twig->setPreloadsRenderer(
                            static fn(?string $nonce = null): string => $assets->renderPreloads($nonce),
                        );
                    }
                }
                if ($container->has(SeoInterface::class)) {
                    $seo = $container->get(SeoInterface::class);
                    if ($seo instanceof SeoInterface) {
                        $twig->setSeoRenderer(
                            static function (?string $nonce = null) use ($seo, $container): string {
                                if ($container->has(HookDispatcherInterface::class)) {
                                    $hooks = $container->get(HookDispatcherInterface::class);
                                    if ($hooks instanceof HookDispatcherInterface) {
                                        $hooks->filter(HookName::SEO_META_BUILD->value, $seo);
                                    }
                                }

                                return $seo->renderAll($nonce, false);
                            },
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
                if ($container->has(ThemePreferenceServiceInterface::class)) {
                    $prefs = $container->get(ThemePreferenceServiceInterface::class);
                    if ($prefs instanceof ThemePreferenceServiceInterface) {
                        $twig->setThemeContextProvider(static fn(): array => [
                            'defaults' => $prefs->defaults(),
                            'active' => $prefs->resolve(),
                        ]);
                    }
                }
                if ($container->has(SiteSettingServiceInterface::class)) {
                    $siteSettings = $container->get(SiteSettingServiceInterface::class);
                    if ($siteSettings instanceof SiteSettingServiceInterface) {
                        $twig->setSiteSettingsProvider(static fn(): array => $siteSettings->all());
                    }
                }
                if ($container->has(NavigationMatcher::class)) {
                    $matcher = $container->get(NavigationMatcher::class);
                    if ($matcher instanceof NavigationMatcher) {
                        $twig->setNavigationMatcher($matcher);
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

        $this->registerCoreAdminNavigation($container);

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

    private function registerCoreAdminNavigation(ContainerInterface $container): void
    {
        if (!$container->has(AdminNavigationRegistryInterface::class)) {
            return;
        }
        $nav = $container->get(AdminNavigationRegistryInterface::class);
        if (!$nav instanceof AdminNavigationRegistryInterface) {
            return;
        }

        $nav->register(new AdminNavItem('core.dashboard', AdminPageName::DASHBOARD, RouteName::ADMIN_DASHBOARD, AdminPageName::DASHBOARD->label(), AdminPageName::DASHBOARD->icon()->value, AdminNavGroup::OVERVIEW, 10, PermissionKey::ADMIN_ACCESS));
        $nav->register(new AdminNavItem('core.settings', AdminPageName::SETTINGS, RouteName::ADMIN_SETTINGS, AdminPageName::SETTINGS->label(), AdminPageName::SETTINGS->icon()->value, AdminNavGroup::SYSTEM, 5, PermissionKey::SYSTEM_MANAGE));
        $nav->register(new AdminNavItem('core.themes', AdminPageName::THEMES, RouteName::ADMIN_THEMES, AdminPageName::THEMES->label(), AdminPageName::THEMES->icon()->value, AdminNavGroup::SYSTEM, 10, PermissionKey::THEME_MANAGE));
        $nav->register(new AdminNavItem('core.extensions', AdminPageName::EXTENSIONS, RouteName::ADMIN_EXTENSIONS, AdminPageName::EXTENSIONS->label(), AdminPageName::EXTENSIONS->icon()->value, AdminNavGroup::SYSTEM, 20, PermissionKey::EXTENSION_MANAGE));
        $nav->register(new AdminNavItem('core.users', AdminPageName::USERS, RouteName::ADMIN_USERS, AdminPageName::USERS->label(), AdminPageName::USERS->icon()->value, AdminNavGroup::ACCESS, 10, PermissionKey::USER_VIEW));
        $nav->register(new AdminNavItem('core.roles', AdminPageName::ROLES, RouteName::ADMIN_ROLES, AdminPageName::ROLES->label(), AdminPageName::ROLES->icon()->value, AdminNavGroup::ACCESS, 20, PermissionKey::ROLE_MANAGE));
        $nav->register(new AdminNavItem('core.audit_logs', AdminPageName::AUDIT_LOGS, RouteName::ADMIN_AUDIT_LOGS, AdminPageName::AUDIT_LOGS->label(), AdminPageName::AUDIT_LOGS->icon()->value, AdminNavGroup::ACCESS, 30, PermissionKey::AUDIT_VIEW));
    }
}
