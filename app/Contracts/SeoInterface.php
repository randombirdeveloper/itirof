<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\RouteName;

interface SeoInterface
{
    public function setTitle(string $title): self;

    public function setDescription(string $description): self;

    public function setCanonical(string $url): self;

    public function setRouteAlternates(RouteName $route, array $params = []): self;

    public function addSitemapEntry(string $loc, string $lastMod): self;

    public function renderMetaTags(): string;

    public function sitemapEntries(): array;
}
