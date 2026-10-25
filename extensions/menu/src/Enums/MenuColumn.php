<?php

declare(strict_types=1);

namespace Extensions\Menu\Enums;

enum MenuColumn: string
{
    case ID = 'id';
    case SLUG = 'slug';
    case MENU_ID = 'menu_id';
    case PARENT_ID = 'parent_id';
    case POSITION = 'position';
    case TARGET_TYPE = 'target_type';
    case TARGET_VALUE = 'target_value';
    case ITEM_ID = 'item_id';
    case LOCALE = 'locale';
    case LABEL = 'label';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';
    public function label(): string
    {
        return $this->value;
    }
}
