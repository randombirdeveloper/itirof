<?php

declare(strict_types=1);

namespace Extensions\Menu\Enums;

enum MenuRoute: string
{
    case ADMIN_INDEX = 'ext.menu.admin.index';
    case ADMIN_STORE = 'ext.menu.admin.store';
    case ADMIN_EDIT = 'ext.menu.admin.edit';
    case ADMIN_RENAME = 'ext.menu.admin.rename';
    case ADMIN_DELETE = 'ext.menu.admin.delete';
    case ADMIN_ITEM_STORE = 'ext.menu.admin.item.store';
    case ADMIN_ITEM_UPDATE = 'ext.menu.admin.item.update';
    case ADMIN_ITEM_MOVE = 'ext.menu.admin.item.move';
    case ADMIN_ITEM_DELETE = 'ext.menu.admin.item.delete';
    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-bars';
    }
}
