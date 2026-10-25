<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\HttpMethod;
use App\Enums\Locale;
use App\Enums\RouteName;
use App\Http\Routing\RouteDefinition;
use App\Http\Routing\RouteMatch;

interface RouterInterface
{
    public function add(RouteDefinition $route): void;

    public function removeByExtension(string $extensionNamespace): void;

    public function setLocaleSlugs(Locale $locale, array $slugs): void;

    public function compile(): array;

    public function match(HttpMethod $method, string $path): RouteMatch;

    public function matchOrNull(HttpMethod $method, string $path): ?RouteMatch;

    public function url(RouteName|string $name, array $params = [], ?Locale $locale = null): string;

    public function routes(): array;

    public function adminRoutes(): array;
}
