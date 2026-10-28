<?php

declare(strict_types=1);

namespace App\View;

use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Contracts\ConfigInterface;
use App\Contracts\FormatterInterface;
use App\Contracts\LocalizedDateInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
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
use Twig\Loader\FilesystemLoader;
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
    private ?Closure $adminSidebarRenderer = null;
    private ?Closure $flashProvider = null;
    private ?Closure $themeContextProvider = null;
    private ?array $themeContextCache = null;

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
        $this->themeContextCache = null;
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

    public function setAdminSidebarRenderer(Closure $renderer): void
    {
        $this->adminSidebarRenderer = $renderer;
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
            $coreDir = rtrim($this->fileConfig->path(FileConfig::VIEWS), '/\\');
            $coreIndex = array_search($coreDir, $this->paths, true);
            if (is_int($coreIndex)) {
                array_splice($this->paths, $coreIndex, 0, [$normalized]);
            } else {
                $this->paths[] = $normalized;
            }
        }

        $this->twig = null;
    }

    public function removePath(string $directory): void
    {
        $normalized = rtrim($directory, '/\\');
        $this->paths = array_values(array_filter(
            $this->paths,
            static fn(mixed $p): bool => is_string($p) && $p !== $normalized,
        ));
        $this->twig = null;
    }

    public function render(ViewName|string $view, array $context = []): string
    {
        $templateName = $view instanceof ViewName ? $view->value : $view;
        $normalizedContext = [];
        foreach ($context as $key => $val) {
            $normalizedContext[(string) $key] = $val;
        }
        $siteUrl = rtrim($this->config->getString(\App\Enums\ConfigKey::SITE_URL, $this->config->getString(\App\Enums\ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $assetsUrl = rtrim($this->config->getString(\App\Enums\ConfigKey::ASSETS_URL, FileConfig::ASSETS_URL), '/');
        if (str_starts_with($assetsUrl, '/')) {
            $assetsUrl = $siteUrl . $assetsUrl;
        }
        $rawThemeCtx = $this->themeContextCache ??= ($this->themeContextProvider !== null ? ($this->themeContextProvider)() : []);
        $themeCtx = is_array($rawThemeCtx) ? $rawThemeCtx : [];
        $defaults = is_array($themeCtx['defaults'] ?? null) ? $themeCtx['defaults'] : [];
        $active = is_array($themeCtx['active'] ?? null) ? $themeCtx['active'] : $defaults;
        $normalizedContext[ViewKey::LOCALE->value] ??= $this->translator->locale()->value;
        $normalizedContext['site_url'] ??= $siteUrl;
        $normalizedContext['assets_url'] ??= $assetsUrl;
        $normalizedContext['theme_defaults'] ??= $defaults;
        $normalizedContext['default_theme_mode'] ??= $defaults['mode'] ?? 'light';
        $normalizedContext['default_theme_accent'] ??= $defaults['accent'] ?? 'crimson';
        $normalizedContext['active_theme_mode'] ??= $active['mode'] ?? 'light';
        $normalizedContext['active_theme_accent'] ??= $active['accent'] ?? 'crimson';
        $normalizedContext['active_theme_font'] ??= $active['font'] ?? 'dynamic';
        $normalizedContext['active_theme_nav'] ??= $active['nav'] ?? 'header';
        $normalizedContext['active_theme_columns'] ??= $active['columns'] ?? 'double';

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
        $html = $this->render($view, $context);

        return new Response(
            $status,
            ['Content-Type' => 'text/html; charset=utf-8'],
            new Stream($html),
        );
    }

    private function environment(): Environment
    {
        if ($this->twig !== null) {
            return $this->twig;
        }

        $validPaths = array_values(array_filter(
            $this->paths,
            static fn(mixed $p): bool => is_string($p) && is_dir($p),
        ));
        $loader = new FilesystemLoader($validPaths);
        $cacheDir = $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'twig');
        $env = new Environment($loader, [
            'autoescape' => 'html',
            'cache' => $cacheDir,
            'auto_reload' => true,
            'strict_variables' => false,
        ]);

        $this->registerFunctions($env);

        return $this->twig = $env;
    }

    private function registerFunctions(Environment $env): void
    {
        $env->addFunction(new TwigFunction(
            't',
            fn(LangKey|string $key, array $params = [], ?string $namespace = null): string => $this->translator->get($key, $params, null, $namespace ?? 'core'),
        ));
        $env->addFunction(new TwigFunction(
            'route',
            function (RouteName|string $name, array $params = [], ?string $locale = null): string {
                $routeTarget = $name instanceof RouteName ? $name : (RouteName::tryFrom($name) ?? $name);
                $localeEnum = $locale !== null ? Locale::tryFrom($locale) : $this->translator->locale();

                return $this->router->url($routeTarget, $params, $localeEnum);
            },
        ));
        $env->addFunction(new TwigFunction('csrf_token', function (): string {
            $token = $this->csrfTokenProvider !== null ? ($this->csrfTokenProvider)() : '';

            return is_string($token) ? $token : '';
        }));
        $env->addFunction(new TwigFunction('csrf', function (): Markup {
            $token = $this->csrfTokenProvider !== null ? ($this->csrfTokenProvider)() : '';
            $value = is_string($token) ? $token : '';

            return new Markup(trim($this->render(ViewName::FORM_INPUT, ['type' => 'hidden', 'name' => '_csrf', 'value' => $value])), 'UTF-8');
        }));
        $env->addFunction(new TwigFunction('asset', fn(string $path): string => $this->resolveAssetUrl($path)));
        $env->addFunction(new TwigFunction('asset_styles', function (?string $nonce = null): Markup {
            $output = $this->stylesRenderer !== null ? ($this->stylesRenderer)($nonce) : '';

            return new Markup(is_string($output) ? $output : '', 'UTF-8');
        }));
        $env->addFunction(new TwigFunction('asset_scripts', function (?string $nonce = null): Markup {
            $output = $this->scriptsRenderer !== null ? ($this->scriptsRenderer)($nonce) : '';

            return new Markup(is_string($output) ? $output : '', 'UTF-8');
        }));
        $env->addFunction(new TwigFunction('hook', function (BackedEnum|string $hook, array $payload = []): Markup {
            $hookName = $hook instanceof BackedEnum ? (string) $hook->value : $hook;
            $output = $this->hookRenderer !== null ? ($this->hookRenderer)($hookName, $payload) : '';

            return new Markup(is_string($output) ? $output : '', 'UTF-8');
        }));
        $env->addFunction(new TwigFunction('localized_date', fn(DateTimeInterface|string $date): string => $this->localizedDate->format($date)));
        $env->addFunction(new TwigFunction('format_number', fn(int|float $number, int $decimals = 0): string => $this->formatter->number($number, $decimals)));
        $env->addFunction(new TwigFunction('admin_sidebar', function (string $activePageName = '', string $sidebarState = 'expanded'): Markup {
            $output = $this->adminSidebarRenderer !== null ? ($this->adminSidebarRenderer)($activePageName, $sidebarState) : '';

            return new Markup(is_string($output) ? $output : '', 'UTF-8');
        }));
        foreach ([
            'ui_input' => ViewName::FORM_INPUT,
            'ui_textarea' => ViewName::FORM_TEXTAREA,
            'ui_select' => ViewName::FORM_SELECT,
            'ui_checkbox' => ViewName::FORM_CHECKBOX,
            'ui_button' => ViewName::FORM_BUTTON,
        ] as $fnName => $viewEnum) {
            $env->addFunction(new TwigFunction($fnName, function (array $props = []) use ($viewEnum): Markup {
                if (isset($props['data']) && is_array($props['data'])) {
                    $props['data'] = array_filter($props['data'], static fn(mixed $k): bool => is_string($k) && preg_match('/^[a-zA-Z0-9_-]+$/', $k) === 1, ARRAY_FILTER_USE_KEY);
                }

                return new Markup(trim($this->render($viewEnum, $props)), 'UTF-8');
            }));
        }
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
        $siteUrl = rtrim($this->config->getString(\App\Enums\ConfigKey::SITE_URL, $this->config->getString(\App\Enums\ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $base = rtrim($this->config->getString(\App\Enums\ConfigKey::ASSETS_URL, FileConfig::ASSETS_URL), '/');

        return (str_starts_with($base, '/') ? $siteUrl . $base : $base) . '/' . $clean;
    }
}
