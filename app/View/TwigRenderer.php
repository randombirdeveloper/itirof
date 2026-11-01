<?php

declare(strict_types=1);

namespace App\View;

use App\Cache\RevalidatingStore;
use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Contracts\ConfigInterface;
use App\Contracts\FormatterInterface;
use App\Contracts\LocalizedDateInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\ConfigKey;
use App\Enums\Environment as AppEnv;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\RouteName;
use App\Enums\ViewKey;
use App\Enums\ViewName;
use App\Http\Message\Response;
use App\Http\Message\Stream;
use App\Http\Routing\Router;
use App\I18n\Translator;
use App\Support\Formatter;
use App\Support\LocalizedDate;
use BackedEnum;
use Closure;
use DateTimeInterface;
use Psr\Http\Message\ResponseInterface;
use Twig\Environment;
use Twig\Markup;
use Twig\TwigFunction;

final class TwigRenderer implements ViewRendererInterface
{
    private array $paths = [];
    private ?Environment $twig = null;
    private ?Closure $csrfTokenProvider = null;
    private ?Closure $hookRenderer = null;
    private ?Closure $assetResolver = null;
    private ?Closure $stylesRenderer = null;
    private ?Closure $scriptsRenderer = null;
    private ?Closure $preloadsRenderer = null;
    private ?Closure $seoRenderer = null;
    private ?Closure $adminSidebarRenderer = null;
    private ?Closure $flashProvider = null;
    private ?Closure $themeContextProvider = null;
    private ?Closure $siteSettingsProvider = null;
    private ?Closure $cspNonceProvider = null;
    private ?NavigationMatcher $navigationMatcher = null;
    private ?string $memoSiteUrl = null;
    private ?string $memoAssetsUrl = null;

    public function __construct(
        private readonly ConfigInterface $config = new ConfigRepository(),
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly TranslatorInterface $translator = new Translator(),
        private readonly Router $router = new Router(),
        private readonly LocalizedDateInterface $localizedDate = new LocalizedDate(),
        private readonly FormatterInterface $formatter = new Formatter(),
    ) {
        $coreViewDir = $this->fileConfig->path(FileConfig::VIEWS);
        if (is_dir($coreViewDir)) {
            $this->paths[] = $coreViewDir;
        }
    }

    public function setCsrfTokenProvider(Closure $provider): void
    {
        $this->csrfTokenProvider = $provider;
    }
    public function setFlashProvider(Closure $provider): void
    {
        $this->flashProvider = $provider;
    }
    public function setThemeContextProvider(Closure $provider): void
    {
        $this->themeContextProvider = $provider;
    }
    public function setHookRenderer(Closure $renderer): void
    {
        $this->hookRenderer = $renderer;
    }
    public function setAssetResolver(Closure $resolver): void
    {
        $this->assetResolver = $resolver;
    }
    public function setStylesRenderer(Closure $renderer): void
    {
        $this->stylesRenderer = $renderer;
    }
    public function setScriptsRenderer(Closure $renderer): void
    {
        $this->scriptsRenderer = $renderer;
    }
    public function setPreloadsRenderer(Closure $renderer): void
    {
        $this->preloadsRenderer = $renderer;
    }
    public function setSeoRenderer(Closure $renderer): void
    {
        $this->seoRenderer = $renderer;
    }
    public function setAdminSidebarRenderer(Closure $renderer): void
    {
        $this->adminSidebarRenderer = $renderer;
    }
    public function setCspNonceProvider(Closure $provider): void
    {
        $this->cspNonceProvider = $provider;
    }
    public function setSiteSettingsProvider(Closure $provider): void
    {
        $this->siteSettingsProvider = $provider;
    }
    public function setNavigationMatcher(NavigationMatcher $matcher): void
    {
        $this->navigationMatcher = $matcher;
    }

    public function addPath(string $directory, bool $prepend = false): void
    {
        $normalized = rtrim($directory, '/\\');
        if (!is_dir($normalized) || in_array($normalized, $this->paths, true)) {
            return;
        }

        if ($prepend) {
            array_unshift($this->paths, $normalized);
        } else {
            $coreIndex = array_search(rtrim($this->fileConfig->path(FileConfig::VIEWS), '/\\'), $this->paths, true);
            is_int($coreIndex) ? array_splice($this->paths, $coreIndex, 0, [$normalized]) : $this->paths[] = $normalized;
        }

        $this->twig = null;
    }

    public function removePath(string $directory): void
    {
        $normalized = rtrim($directory, '/\\');
        $this->paths = array_values(array_filter($this->paths, static fn(mixed $p): bool => is_string($p) && $p !== $normalized));
        $this->twig = null;
    }

    public function render(ViewName|string $view, array $context = []): string
    {
        $templateName = $view instanceof ViewName ? $view->value : $view;
        $siteUrl = $this->memoSiteUrl ??= rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $assetsUrl = $this->memoAssetsUrl ??= (str_starts_with($b = rtrim($this->config->getString(ConfigKey::ASSETS_URL, FileConfig::ASSETS_URL), '/'), '/') ? $siteUrl . $b : $b);
        $tCtx = $this->themeContextProvider !== null && is_array($raw = ($this->themeContextProvider)()) ? $raw : [];
        $defaults = is_array($tCtx['defaults'] ?? null) ? $tCtx['defaults'] : [];
        $active = is_array($tCtx['active'] ?? null) ? $tCtx['active'] : $defaults;
        $sData = $this->siteSettingsProvider !== null && is_array($rawS = ($this->siteSettingsProvider)()) ? $rawS : [];
        $siteNameRaw = $sData['site_name'] ?? 'itirof';
        $siteName = is_scalar($siteNameRaw) ? (string) $siteNameRaw : 'itirof';
        $logoTextRaw = $sData['logo_text'] ?? $siteName;
        $logoText = is_scalar($logoTextRaw) ? (string) $logoTextRaw : $siteName;
        $demoMode = (bool) ($sData['demo_mode'] ?? false);
        $multiSys = (bool) ($sData['multilingual_enabled'] ?? true);
        $nonce = !isset($context['csp_nonce']) && $this->cspNonceProvider !== null ? ($this->cspNonceProvider)() : ($context['csp_nonce'] ?? '');
        if (isset($context['current_page']) && is_string($context['current_page'])) {
            $this->navigationMatcher?->setCurrentPage($context['current_page']);
        }

        $normalizedContext = array_merge([
            ViewKey::LOCALE->value => $this->translator->locale()->value,
            'current_path' => $this->navigationMatcher?->currentPath() ?? '',
            'site_url' => $siteUrl,
            'assets_url' => $assetsUrl,
            'csp_nonce' => $nonce,
            'site_name' => $siteName,
            'logo_text' => $logoText,
            'site_settings' => $sData,
            'settings' => $sData,
            'demo_mode' => $demoMode,
            'multilingual_enabled' => $multiSys,
            'theme_defaults' => $defaults,
            'default_theme_mode' => $defaults['mode'] ?? 'light',
            'default_theme_accent' => $defaults['accent'] ?? 'crimson',
            'active_theme_mode' => $active['mode'] ?? 'light',
            'active_theme_accent' => $active['accent'] ?? 'crimson',
            'active_theme_font' => $active['font'] ?? 'dynamic',
            'active_theme_nav' => $active['nav'] ?? 'header',
            'active_theme_columns' => $active['columns'] ?? 'double',
            'multilingual_content' => (bool) ($defaults['multilingual_content'] ?? true),
        ], $context);

        return $this->environment()->render($templateName, $normalizedContext);
    }

    public function renderResponse(ViewName|string $view, array $context = [], int $status = 200): ResponseInterface
    {
        if (!isset($context['alert_message']) && $this->flashProvider !== null) {
            $flash = ($this->flashProvider)();
            if (is_array($flash) && is_string($flash['message'] ?? null) && $flash['message'] !== '') {
                $context['alert_message'] = $flash['message'];
                $context['alert_variant'] ??= is_string($flash['type'] ?? null) ? $flash['type'] : 'info';
            }
        }

        return new Response($status, ['Content-Type' => 'text/html; charset=utf-8'], new Stream($this->render($view, $context)));
    }

    private function environment(): Environment
    {
        if ($this->twig !== null) {
            return $this->twig;
        }

        $validPaths = array_values(array_filter($this->paths, 'is_string'));
        $useDisk = $this->config->environment() !== AppEnv::TESTING && $this->fileConfig->root() === FileConfig::rootPath();
        $mapFile = $useDisk ? $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'twig_map.json') : '';
        $pathKey = hash('sha256', implode('|', $validPaths));
        $freshness = $useDisk ? new RevalidatingStore($this->fileConfig, FileConfig::CACHE_FILE_TWIG_FRESHNESS, $this->config->getInt(ConfigKey::CACHE_REVALIDATE_SECONDS, 60)) : null;
        $loader = new CachedTemplateLoader($validPaths, $mapFile, $pathKey, $freshness);
        $env = new Environment($loader, [
            'autoescape' => 'html',
            'cache' => $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'twig'),
            'auto_reload' => true,
            'strict_variables' => false,
        ]);
        $this->registerFunctions($env);

        return $this->twig = $env;
    }

    private function registerFunctions(Environment $env): void
    {
        $env->addFunction(new TwigFunction('t', fn(LangKey|string $key, array $params = [], ?string $namespace = null): string => $this->translator->get($key, $params, null, $namespace ?? 'core')));
        $env->addFunction(new TwigFunction('route', function (RouteName|string $name, array $params = [], ?string $locale = null): string {
            try {
                return $this->router->url($name instanceof RouteName ? $name : (RouteName::tryFrom($name) ?? $name), $params, $locale !== null ? Locale::tryFrom($locale) : $this->translator->locale());
            } catch (\Throwable) {
                return '#';
            }
        }));
        $env->addFunction(new TwigFunction('route_has', fn(string $name): bool => isset($this->router->routes()[$name])));
        $env->addFunction(new TwigFunction('csrf_token', fn(): string => $this->csrfTokenProvider !== null && is_string($t = ($this->csrfTokenProvider)()) ? $t : ''));
        $env->addFunction(new TwigFunction('csrf', fn(): Markup => new Markup(trim($this->render(ViewName::FORM_INPUT, ['type' => 'hidden', 'name' => '_csrf', 'value' => $this->csrfTokenProvider !== null && is_string($t = ($this->csrfTokenProvider)()) ? $t : ''])), 'UTF-8')));
        $env->addFunction(new TwigFunction('asset', fn(string $path): string => $this->resolveAssetUrl($path)));
        $env->addFunction(new TwigFunction('asset_styles', fn(array $c, ?string $n = null): Markup => $this->markup($this->stylesRenderer !== null ? ($this->stylesRenderer)($n ?? (is_string($c['csp_nonce'] ?? null) ? $c['csp_nonce'] : null)) : ''), ['needs_context' => true]));
        $env->addFunction(new TwigFunction('asset_scripts', fn(array $c, ?string $n = null): Markup => $this->markup($this->scriptsRenderer !== null ? ($this->scriptsRenderer)($n ?? (is_string($c['csp_nonce'] ?? null) ? $c['csp_nonce'] : null)) : ''), ['needs_context' => true]));
        $env->addFunction(new TwigFunction('asset_preloads', fn(array $c, ?string $n = null): Markup => $this->markup($this->preloadsRenderer !== null ? ($this->preloadsRenderer)($n ?? (is_string($c['csp_nonce'] ?? null) ? $c['csp_nonce'] : null)) : ''), ['needs_context' => true]));
        $env->addFunction(new TwigFunction('seo_meta', fn(array $c, ?string $n = null): Markup => $this->markup($this->seoRenderer !== null ? ($this->seoRenderer)($n ?? (is_string($c['csp_nonce'] ?? null) ? $c['csp_nonce'] : null)) : ''), ['needs_context' => true]));
        $env->addFunction(new TwigFunction('hook', function (array $c, BackedEnum|string $hook, array $payload = []): Markup {
            if (!isset($payload['nonce']) && isset($c['csp_nonce']) && is_string($c['csp_nonce']) && $c['csp_nonce'] !== '') {
                $payload['nonce'] = $c['csp_nonce'];
            }

            return $this->markup($this->hookRenderer !== null ? ($this->hookRenderer)($hook instanceof BackedEnum ? (string) $hook->value : $hook, $payload) : '');
        }, ['needs_context' => true]));
        $env->addFunction(new TwigFunction('localized_date', fn(DateTimeInterface|string $date): string => $this->localizedDate->format($date)));
        $env->addFunction(new TwigFunction('format_number', fn(int|float $number, int $decimals = 0): string => $this->formatter->number($number, $decimals)));
        $env->addFunction(new TwigFunction('is_nav_active', fn(string $url): bool => $this->navigationMatcher?->isActive($url) ?? false));
        $env->addFunction(new TwigFunction('admin_sidebar', fn(string $activePageName = '', string $sidebarState = 'expanded'): Markup => $this->markup($this->adminSidebarRenderer !== null ? ($this->adminSidebarRenderer)($activePageName, $sidebarState) : '')));
        foreach (['ui_input' => ViewName::FORM_INPUT, 'ui_textarea' => ViewName::FORM_TEXTAREA, 'ui_select' => ViewName::FORM_SELECT, 'ui_checkbox' => ViewName::FORM_CHECKBOX, 'ui_button' => ViewName::FORM_BUTTON, 'ui_picture' => ViewName::MEDIA_PICTURE] as $fnName => $viewEnum) {
            $env->addFunction(new TwigFunction($fnName, function (array $props = []) use ($viewEnum): Markup {
                if (isset($props['data']) && is_array($props['data'])) {
                    $props['data'] = array_filter($props['data'], static fn(mixed $k): bool => is_string($k) && preg_match('/^[a-zA-Z0-9_-]+$/', $k) === 1, ARRAY_FILTER_USE_KEY);
                }

                return new Markup(trim($this->render($viewEnum, $props)), 'UTF-8');
            }));
        }
    }

    private function markup(mixed $output): Markup
    {
        return new Markup(is_string($output) ? $output : '', 'UTF-8');
    }

    private function resolveAssetUrl(string $path): string
    {
        if ($this->assetResolver !== null) {
            $resolved = ($this->assetResolver)($path);
            if (is_string($resolved)) {
                return $resolved;
            }
        }
        $clean = ltrim($path, '/');
        $distPrefix = FileConfig::ASSETS_DIST . '/';
        if (str_starts_with($clean, $distPrefix)) {
            $clean = substr($clean, strlen($distPrefix));
        }
        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $base = rtrim($this->config->getString(ConfigKey::ASSETS_URL, FileConfig::ASSETS_URL), '/');

        return (str_starts_with($base, '/') ? $siteUrl . $base : $base) . '/' . $clean;
    }
}
