<?php

declare(strict_types=1);

namespace Extensions\Seo\DTO;

use Extensions\Seo\Enums\SeoChangeFreq;

final readonly class SitemapEntry
{
    public function __construct(
        public string $loc,
        public ?string $lastmod = null,
        public ?SeoChangeFreq $changefreq = null,
        public ?float $priority = null,
    ) {}

    public function toArray(): array
    {
        return [
            'loc' => $this->loc,
            'lastmod' => $this->lastmod,
            'changefreq' => $this->changefreq?->value,
            'priority' => $this->priority !== null ? number_format($this->priority, 1, '.', '') : null,
        ];
    }
}
