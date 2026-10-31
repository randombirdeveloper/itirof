<?php

declare(strict_types=1);

namespace Extensions\Feed\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateFeedSettingsRequest
{
    public function __construct(
        public string $rss_enabled = '0',
        public string $json_feed_enabled = '0',
        public string $og_image_enabled = '0',
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $feed_limit = 50,
        #[Rule(RuleName::INTEGER)]
        public int $feed_cache_ttl = 300,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '160')]
        public string $feed_title = 'Latest Confessions',
        #[Rule(RuleName::MAX_LENGTH, '320')]
        public string $feed_description = 'Community confessions and stories',
    ) {}
}
