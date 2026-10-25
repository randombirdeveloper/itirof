<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\MiddlewareGroup;
use App\Enums\RouteName;

final readonly class RouteDefinition
{
    public string $routeName;
    public string $slugKey;

    public function __construct(
        RouteName|string $name,
        public HttpMethod $method,
        LangKey|string $slugKey,
        public string $controller,
        public string $action,
        public MiddlewareGroup $group = MiddlewareGroup::WEB,
        public array $constraints = [],
        public ?Locale $lockedLocale = null,
        public bool $localized = true,
        public ?string $permission = null,
        public ?string $extensionNamespace = null,
        public bool $isAdmin = false,
        public ?string $pageName = null,
    ) {
        $this->routeName = $name instanceof RouteName ? $name->value : $name;
        $this->slugKey = $slugKey instanceof LangKey ? $slugKey->value : $slugKey;
    }
}
