<?php

declare(strict_types=1);

namespace Extensions\Feed\DTO;

use App\Contracts\ResponseDtoInterface;

final readonly class FeedSettingsDto implements ResponseDtoInterface
{
    public function __construct(
        public bool $rssEnabled,
        public bool $jsonFeedEnabled,
        public bool $ogImageEnabled,
        public int $feedLimit,
        public int $feedCacheTtl,
        public string $feedTitle,
        public string $feedDescription,
    ) {}

    public function toArray(): array
    {
        return [
            'rss_enabled' => $this->rssEnabled,
            'json_feed_enabled' => $this->jsonFeedEnabled,
            'og_image_enabled' => $this->ogImageEnabled,
            'feed_limit' => $this->feedLimit,
            'feed_cache_ttl' => $this->feedCacheTtl,
            'feed_title' => $this->feedTitle,
            'feed_description' => $this->feedDescription,
        ];
    }
}
