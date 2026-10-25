<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\ConfigInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\ConfigKey;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\RouteName;
use App\Exceptions\NotFoundException;

final class Router implements RouterInterface
{
    private array $routes = [];
    private array $localeSlugs = [];
    private ?array $compiled = null;
    private ?TranslatorInterface $translator = null;

    public function __construct(
        private readonly ConfigInterface $config = new ConfigRepository(),
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly FileLoaderInterface $fileLoader = new FileLoader(),
        ?TranslatorInterface $translator = null,
    ) {
        $this->translator = $translator;
        $this->loadDefaultLocaleSlugs();
    }

    public function setTranslator(TranslatorInterface $translator): void
    {
        $this->translator = $translator;
        $this->compiled = null;
    }

    public function add(RouteDefinition $route): void
    {
        $existing = $this->routes[$route->routeName] ?? null;
        if ($existing instanceof RouteDefinition && $existing->extensionNamespace === null && $route->extensionNamespace !== null) {
            return;
        }
        $this->routes[$route->routeName] = $route;
        $this->compiled = null;
    }

    public function removeByExtension(string $extensionNamespace): void
    {
        foreach ($this->routes as $name => $route) {
            if ($route instanceof RouteDefinition && $route->extensionNamespace === $extensionNamespace) {
                unset($this->routes[$name]);
            }
        }
        $this->compiled = null;
    }

    public function setLocaleSlugs(Locale $locale, array $slugs): void
    {
        $this->localeSlugs[$locale->value] = $slugs;
        $this->compiled = null;
    }

    public function routes(): array
    {
        return $this->routes;
    }

    public function adminRoutes(): array
    {
        return array_filter(
            $this->routes,
            static fn(mixed $route): bool => $route instanceof RouteDefinition && $route->isAdmin,
        );
    }

    public function compile(): array
    {
        if ($this->compiled !== null) {
            return $this->compiled;
        }

        $entries = [];
        foreach ($this->routes as $route) {
            if (!$route instanceof RouteDefinition) {
                continue;
            }
            $locked = $this->resolveLockedLocale($route);
            if (!$route->localized) {
                $slug = $this->resolveRouteSlug($route, $this->config->defaultLocale());
                $entries[] = $this->buildCompiledEntry($route, $this->config->defaultLocale(), $locked, '/' . ltrim($slug, '/'));
                continue;
            }
            $targetLocales = $locked !== null ? [$locked] : $this->config->supportedLocales();
            foreach ($targetLocales as $locale) {
                if ($locale instanceof Locale) {
                    $trimmed = trim($this->resolveRouteSlug($route, $locale), '/');
                    $pattern = $trimmed === '' ? '/' . $locale->value : '/' . $locale->value . '/' . $trimmed;
                    $entries[] = $this->buildCompiledEntry($route, $locale, $locked, $pattern);
                }
            }
        }

        return $this->compiled = $entries;
    }

    public function cacheCompiledRoutes(): string
    {
        $cachePath = $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'routes.json');
        $json = json_encode($this->compile(), JSON_UNESCAPED_SLASHES);
        if (is_string($json)) {
            $this->fileLoader->writeFile($cachePath, $json);
        }

        return $cachePath;
    }

    public function match(HttpMethod $method, string $path): RouteMatch
    {
        $normalized = '/' . trim($path, '/');

        return $this->matchOrNull($method, $path)
            ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['path' => $normalized !== '/' ? rtrim($normalized, '/') : '/']);
    }

    public function matchOrNull(HttpMethod $method, string $path): ?RouteMatch
    {
        $normalizedPath = '/' . trim($path, '/');
        if ($normalizedPath !== '/') {
            $normalizedPath = rtrim($normalizedPath, '/');
        }

        foreach ($this->compile() as $entry) {
            if (!is_array($entry) || ($entry['method'] ?? '') !== $method->value) {
                continue;
            }
            $regex = is_string($entry['regex'] ?? null) ? $entry['regex'] : '';
            if ($regex === '' || !preg_match($regex, $normalizedPath, $matches)) {
                continue;
            }
            $routeName = is_string($entry['name'] ?? null) ? $entry['name'] : '';
            $route = $this->routes[$routeName] ?? null;
            if (!$route instanceof RouteDefinition) {
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $localeStr = is_string($entry['locale'] ?? null) ? $entry['locale'] : Locale::EN->value;
            $lockedStr = is_string($entry['locked'] ?? null) ? $entry['locked'] : null;

            return new RouteMatch(
                $route,
                Locale::tryFrom($localeStr) ?? $this->config->defaultLocale(),
                $params,
                $lockedStr !== null ? Locale::tryFrom($lockedStr) : null,
            );
        }

        if ($method === HttpMethod::GET) {
            $rootLocale = $normalizedPath === '/' ? $this->config->defaultLocale() : Locale::tryFrom(ltrim($normalizedPath, '/'));
            $homeRoute = $this->routes[RouteName::HOME->value] ?? null;
            if ($rootLocale !== null && $homeRoute instanceof RouteDefinition) {
                return new RouteMatch($homeRoute, $rootLocale, [], null);
            }
            $adminRootRoute = $this->routes[RouteName::ADMIN->value] ?? null;
            if ($adminRootRoute instanceof RouteDefinition) {
                $bare = ltrim($normalizedPath, '/');
                foreach ($this->config->supportedLocales() as $loc) {
                    if ($loc instanceof Locale && $bare === trim($this->resolveAdminPrefix($loc), '/')) {
                        return new RouteMatch($adminRootRoute, $loc, [], null);
                    }
                }
            }
        }

        return null;
    }

    public function url(RouteName|string $name, array $params = [], ?Locale $locale = null): string
    {
        $routeName = $name instanceof RouteName ? $name->value : $name;
        $route = $this->routes[$routeName] ?? null;
        if (!$route instanceof RouteDefinition) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['route' => $routeName]);
        }

        $effectiveLocale = $this->resolveLockedLocale($route) ?? $locale ?? $this->config->defaultLocale();
        $slug = $this->resolveRouteSlug($route, $effectiveLocale);

        foreach ($params as $key => $value) {
            if (is_string($key) && is_scalar($value)) {
                $slug = str_replace('{' . $key . '}', rawurlencode((string) $value), $slug);
            }
        }

        $trimmed = trim($slug, '/');
        if (!$route->localized) {
            return '/' . $trimmed;
        }

        return $trimmed === '' ? '/' . $effectiveLocale->value : '/' . $effectiveLocale->value . '/' . $trimmed;
    }

    private function resolveLockedLocale(RouteDefinition $route): ?Locale
    {
        if ($route->lockedLocale !== null) {
            return $route->lockedLocale;
        }
        $configured = $this->config->getArray(ConfigKey::ROUTES_LOCKED)[$route->routeName] ?? null;

        return $configured instanceof Locale ? $configured : (is_string($configured) ? Locale::tryFrom($configured) : null);
    }

    private function resolveRouteSlug(RouteDefinition $route, Locale $locale): string
    {
        $slug = $this->resolveSlug($route->slugKey, $locale);
        if (!$route->isAdmin) {
            return $slug;
        }
        $adminPrefix = trim($this->resolveAdminPrefix($locale), '/');
        $childSlug = trim($slug, '/');

        return $childSlug === '' ? $adminPrefix : $adminPrefix . '/' . $childSlug;
    }

    private function resolveAdminPrefix(Locale $locale): string
    {
        $configured = trim($this->config->getString(ConfigKey::ADMIN_DIR, FileConfig::ADMIN_DIR), '/');
        if ($configured !== '' && $configured !== FileConfig::ADMIN_DIR) {
            return $configured;
        }
        $localized = $this->resolveSlug(LangKey::ROUTE_ADMIN->value, $locale);

        return $localized !== '' && $localized !== 'admin' ? $localized : ($configured !== '' ? $configured : FileConfig::ADMIN_DIR);
    }

    private function resolveSlug(string $slugKey, Locale $locale): string
    {
        $shortKey = str_starts_with($slugKey, 'routes.') ? substr($slugKey, 7) : $slugKey;
        $localeMap = $this->localeSlugs[$locale->value] ?? [];
        if (is_array($localeMap)) {
            if (isset($localeMap[$shortKey]) && is_string($localeMap[$shortKey])) {
                return $localeMap[$shortKey];
            }
            if (isset($localeMap[$slugKey]) && is_string($localeMap[$slugKey])) {
                return $localeMap[$slugKey];
            }
        }
        if ($this->translator !== null && $this->translator->has($slugKey, $locale)) {
            return $this->translator->get($slugKey, locale: $locale);
        }

        return str_replace('.', '/', $shortKey);
    }

    private function buildCompiledEntry(RouteDefinition $route, Locale $locale, ?Locale $locked, string $pathPattern): array
    {
        $parts = preg_split('/(\{[a-zA-Z_][a-zA-Z0-9_]*\})/', $pathPattern, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$pathPattern];
        $regex = '';
        foreach ($parts as $part) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $part, $m) === 1) {
                $constraint = $route->constraints[$m[1]] ?? '[^/]+';
                $regex .= '(?P<' . $m[1] . '>' . (is_string($constraint) ? $constraint : '[^/]+') . ')';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }

        return [
            'name' => $route->routeName,
            'method' => $route->method->value,
            'locale' => $locale->value,
            'locked' => $locked?->value,
            'pattern' => $pathPattern,
            'regex' => '#^' . $regex . '$#D',
            'is_admin' => $route->isAdmin,
            'page_name' => $route->pageName,
        ];
    }

    private function loadDefaultLocaleSlugs(): void
    {
        foreach ($this->config->supportedLocales() as $locale) {
            if ($locale instanceof Locale) {
                $path = $this->fileConfig->path(FileConfig::LANG, $locale->value . '/routes.php');
                if ($this->fileLoader->exists($path)) {
                    $this->localeSlugs[$locale->value] = $this->fileLoader->loadPhpArray($path);
                }
            }
        }
    }
}
