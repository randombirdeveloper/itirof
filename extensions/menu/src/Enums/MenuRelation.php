<?php

declare(strict_types=1);

namespace Extensions\Menu\Enums;

enum MenuRelation: string
{
    case ITEMS = 'items';
    case MENU = 'menu';
    case TRANSLATIONS = 'translations';
    case ITEM = 'item';
    public function label(): string
    {
        return $this->value;
    }
}
