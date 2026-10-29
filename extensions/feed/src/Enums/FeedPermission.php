<?php

declare(strict_types=1);

namespace Extensions\Feed\Enums;

enum FeedPermission: string
{
    case VIEW = 'feed.view';
    case MANAGE = 'feed.manage';
    case SETTINGS = 'feed.settings';

    public function label(): string
    {
        return $this->value;
    }
}
