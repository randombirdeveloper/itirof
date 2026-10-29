<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\RouteName;

interface SeoInterface
{
    public function setTitle(string $title): self;

    public function setDescription(string $description): self;

    public function setKeywords(string $keywords): self;

    public function setCanonical(string $url): self;

    public function setRobots(string $directives): self;

    public function setOpenGraph(string $type, ?string $imageUrl = null, ?string $siteName = null, ?string $locale = null): self;

    public function setTwitterCard(string $cardType = 'summary_large_image', ?string $imageUrl = null): self;

    public function setPaginationLinks(?string $prevUrl, ?string $nextUrl): self;

    public function addSchemaGraph(array $schemaNode): self;

    public function setRouteAlternates(RouteName|string $route, array $params = []): self;

    public function addSitemapEntry(string $loc, string $lastMod): self;

    public function renderMetaTags(?string $nonce = null, bool $includeTitle = true): string;

    public function renderJsonLd(?string $nonce = null): string;

    public function renderAll(?string $nonce = null, bool $includeTitle = true): string;

    public function sitemapEntries(): array;
}
