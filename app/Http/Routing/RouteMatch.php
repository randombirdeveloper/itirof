<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Enums\Locale;

final readonly class RouteMatch
{
    public function __construct(
        public RouteDefinition $route,
        public Locale $locale,
        public array $parameters = [],
        public ?Locale $lockedLocale = null,
    ) {}
}
