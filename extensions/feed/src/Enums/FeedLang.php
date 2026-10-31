<?php

declare(strict_types=1);

namespace Extensions\Feed\Enums;

enum FeedLang: string
{
    case TITLE = 'feed.title';
    case ADMIN_NAV_LABEL = 'feed.nav_label';
    case RSS_ENABLED = 'feed.rss_enabled';
    case JSON_FEED_ENABLED = 'feed.json_feed_enabled';
    case OG_IMAGE_ENABLED = 'feed.og_image_enabled';
    case FEED_LIMIT = 'feed.feed_limit';
    case FEED_CACHE_TTL = 'feed.feed_cache_ttl';
    case FEED_TITLE_LABEL = 'feed.feed_title';
    case FEED_DESC_LABEL = 'feed.feed_desc';
    case DEFAULT_TITLE = 'feed.default_title';
    case DEFAULT_DESC = 'feed.default_desc';
    case SETTINGS_UPDATED = 'feed.settings_updated';
    case ROUTE_ADMIN_INDEX = 'routes.feed_admin';
    case ROUTE_ADMIN_UPDATE = 'routes.feed_admin_update';
    case ROUTE_RSS = 'feed.xml';
    case ROUTE_JSON = 'feed.json';
    case ROUTE_OG_IMAGE = 'og-image/{type}/{id}';

    public function label(): string
    {
        return $this->value;
    }
}
