<?php

declare(strict_types=1);

namespace Extensions\Seo\DTO;

final readonly class CreateMetaRuleDto
{
    public function __construct(
        public string $pathPattern,
        public ?string $title = null,
        public ?string $description = null,
        public ?string $keywords = null,
        public ?string $robots = null,
        public ?string $ogImage = null,
        public bool $isActive = true,
    ) {}
}
