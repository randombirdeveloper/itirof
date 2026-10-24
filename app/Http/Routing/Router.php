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

    public function compile(): array
    {
        if ($this->compiled !== null) {
            return $this->compiled;
        }

        $entries = [];
        $locales = $this->config->supportedLocales();

        foreach ($this->routes as $route) {
            if (!$route instanceof RouteDefinition) {
                continue;
            }
            $locked = $this->resolveLockedLocale($route);

            if (!$route->localized) {
                $slug = $this->resolveSlug($route->slugKey, $this->config->defaultLocale());
                $pathPattern = '/' . ltrim($slug, '/');
                $entries[] = $this->buildCompiledEntry($route, $this->config->defaultLocale(), $locked, $pathPattern);
                continue;
            }

            if ($locked !== null) {
                $slug = $this->resolveSlug($route->slugKey, $locked);
                $trimmed = trim($slug, '/');
                $pathPattern = $trimmed === '' ? '/' . $locked->value : '/' . $locked->value . '/' . $trimmed;
                $entries[] = $this->buildCompiledEntry($route, $locked, $locked, $pathPattern);
                continue;
            }

            foreach ($locales as $locale) {
                if (!$locale instanceof Locale) {
                    continue;
                }
                $slug = $this->resolveSlug($route->slugKey, $locale);
                $trimmed = trim($slug, '/');
                $pathPattern = $trimmed === '' ? '/' . $locale->value : '/' . $locale->value . '/' . $trimmed;
                $entries[] = $this->buildCompiledEntry($route, $locale, null, $pathPattern);
            }
        }

        $this->compiled = $entries;

        return $entries;
    }

    public function cacheCompiledRoutes(): string
    {
        $compiled = $this->compile();
        $cachePath = $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'routes.json');
        $json = json_encode($compiled, JSON_UNESCAPED_SLASHES);
        if (is_string($json)) {
            $this->fileLoader->writeFile($cachePath, $json);
        }

        return $cachePath;
    }

    public function match(HttpMethod $method, string $path): RouteMatch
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

            $params = [];
            foreach ($matches as $key => $val) {
                if (is_string($key)) {
                    $params[$key] = $val;
                }
            }

            $localeStr = is_string($entry['locale'] ?? null) ? $entry['locale'] : Locale::EN->value;
            $lockedStr = is_string($entry['locked'] ?? null) ? $entry['locked'] : null;

            return new RouteMatch(
                $route,
                Locale::tryFrom($localeStr) ?? $this->config->defaultLocale(),
                $params,
                $lockedStr !== null ? Locale::tryFrom($lockedStr) : null,
            );
        }

        throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['path' => $normalizedPath]);
    }

    public function url(RouteName|string $name, array $params = [], ?Locale $locale = null): string
    {
        $routeName = $name instanceof RouteName ? $name->value : $name;
        $route = $this->routes[$routeName] ?? null;
        if (!$route instanceof RouteDefinition) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['route' => $routeName]);
        }

        $locked = $this->resolveLockedLocale($route);
        $effectiveLocale = $locked ?? $locale ?? $this->config->defaultLocale();
        $slug = $this->resolveSlug($route->slugKey, $effectiveLocale);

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

        $lockedMap = $this->config->getArray(ConfigKey::ROUTES_LOCKED);
        $configured = $lockedMap[$route->routeName] ?? null;
        if ($configured instanceof Locale) {
            return $configured;
        }
        if (is_string($configured)) {
            return Locale::tryFrom($configured);
        }

        return null;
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

    private function buildCompiledEntry(
        RouteDefinition $route,
        Locale $locale,
        ?Locale $locked,
        string $pathPattern,
    ): array {
        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $m) use ($route): string {
                $param = $m[1];
                $constraint = $route->constraints[$param] ?? '[^/]+';
                $pattern = is_string($constraint) ? $constraint : '[^/]+';

                return '(?P<' . $param . '>' . $pattern . ')';
            },
            $pathPattern,
        );

        return [
            'name' => $route->routeName,
            'method' => $route->method->value,
            'locale' => $locale->value,
            'locked' => $locked?->value,
            'pattern' => $pathPattern,
            'regex' => '#^' . $regex . '$#',
        ];
    }

    private function loadDefaultLocaleSlugs(): void
    {
        foreach ($this->config->supportedLocales() as $locale) {
            if (!$locale instanceof Locale) {
                continue;
            }
            $path = $this->fileConfig->path(FileConfig::LANG, $locale->value . '/routes.php');
            if ($this->fileLoader->exists($path)) {
                $this->localeSlugs[$locale->value] = $this->fileLoader->loadPhpArray($path);
            }
        }
    }
}
