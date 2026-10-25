<?php

declare(strict_types=1);

namespace Extensions\Menu\Enums;

enum MenuTable: string
{
    case MENUS = 'menus';
    case MENU_ITEMS = 'menu_items';
    case MENU_ITEM_TRANSLATIONS = 'menu_item_translations';
    public function label(): string
    {
        return $this->value;
    }
}
