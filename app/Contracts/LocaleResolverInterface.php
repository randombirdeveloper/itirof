<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\Locale;
use App\Http\Routing\RouteMatch;
use Psr\Http\Message\ServerRequestInterface;

interface LocaleResolverInterface
{
    public function resolve(ServerRequestInterface $request, ?RouteMatch $routeMatch = null): Locale;
}
