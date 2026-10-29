<?php

declare(strict_types=1);

namespace Extensions\Feed\Enums;

enum FeedIcon: string
{
    case FEED = 'fas fa-rss';
    case JSON = 'fas fa-code';
    case IMAGE = 'fas fa-image';
    case SHARE = 'fas fa-share-nodes';

    public function label(): string
    {
        return $this->value;
    }
}
