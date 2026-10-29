<?php

declare(strict_types=1);

namespace Extensions\Feed\Enums;

enum FeedSettingKey: string
{
    case RSS_ENABLED = 'rss_enabled';
    case JSON_FEED_ENABLED = 'json_feed_enabled';
    case OG_IMAGE_ENABLED = 'og_image_enabled';
    case FEED_LIMIT = 'feed_limit';
    case FEED_CACHE_TTL = 'feed_cache_ttl';
    case FEED_TITLE = 'feed_title';
    case FEED_DESCRIPTION = 'feed_description';

    public function label(): string
    {
        return $this->value;
    }
}
