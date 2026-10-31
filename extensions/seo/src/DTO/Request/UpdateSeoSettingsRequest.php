<?php

declare(strict_types=1);

namespace Extensions\Seo\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateSeoSettingsRequest
{
    public function __construct(
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public ?string $title_template = null,
        #[Rule(RuleName::MAX_LENGTH, '320')]
        public ?string $default_description = null,
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public ?string $default_keywords = null,
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public ?string $default_og_image = null,
        #[Rule(RuleName::MAX_LENGTH, '2000')]
        public ?string $robots_txt = null,
        #[Rule(RuleName::MAX_LENGTH, '16')]
        public ?string $sitemap_cache_ttl = null,
    ) {}
}
