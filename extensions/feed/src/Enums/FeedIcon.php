<?php

declare(strict_types=1);

namespace Extensions\Feed\Enums;

enum FeedIcon: string
{
    case FEED = 'fa-solid fa-rss';
    case JSON = 'fa-solid fa-code';
    case IMAGE = 'fa-solid fa-image';
    case SHARE = 'fa-solid fa-share-nodes';

    public function label(): string
    {
        return $this->value;
    }
}
