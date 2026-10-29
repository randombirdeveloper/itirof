<?php

declare(strict_types=1);

namespace Extensions\Feed\Enums;

enum FeedRoute: string
{
    case RSS = 'feed.rss';
    case JSON = 'feed.json';
    case OG_IMAGE = 'feed.og_image';
    case ADMIN_INDEX = 'admin.feed';
    case ADMIN_UPDATE = 'admin.feed.update';

    public function label(): string
    {
        return $this->value;
    }
}
