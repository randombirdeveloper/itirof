<?php

declare(strict_types=1);

namespace Extensions\Menu\Enums;

enum MenuLang: string
{
    case UI_TITLE = 'ext.menu.ui.title';
    case UI_HEADING = 'ext.menu.ui.heading';
    case UI_SLUG_LABEL = 'ext.menu.ui.slug_label';
    case UI_CREATE_BUTTON = 'ext.menu.ui.create_button';
    case UI_RENAME_BUTTON = 'ext.menu.ui.rename_button';
    case UI_DELETE_BUTTON = 'ext.menu.ui.delete_button';
    case UI_ADD_ITEM_BUTTON = 'ext.menu.ui.add_item_button';
    case UI_SAVE_ITEM_BUTTON = 'ext.menu.ui.save_item_button';
    case UI_MOVE_UP = 'ext.menu.ui.move_up';
    case UI_MOVE_DOWN = 'ext.menu.ui.move_down';
    case UI_MOVE_IN = 'ext.menu.ui.move_in';
    case UI_MOVE_OUT = 'ext.menu.ui.move_out';
    case UI_TARGET_TYPE = 'ext.menu.ui.target_type';
    case UI_TARGET_VALUE = 'ext.menu.ui.target_value';
    case UI_ITEM_LABEL = 'ext.menu.ui.item_label';
    case UI_EMPTY = 'ext.menu.ui.empty';

    case ERROR_NOT_FOUND = 'ext.menu.error.not_found';
    case ERROR_INVALID_SLUG = 'ext.menu.error.invalid_slug';
    case ERROR_DUPLICATE_SLUG = 'ext.menu.error.duplicate_slug';
    case ERROR_CYCLE_DETECTED = 'ext.menu.error.cycle_detected';
    case ERROR_MAX_DEPTH = 'ext.menu.error.max_depth';
    case ERROR_INVALID_TARGET = 'ext.menu.error.invalid_target';
    case ERROR_INVALID_MOVE = 'ext.menu.error.invalid_move';

    case COMPONENT_MENU = 'ext.menu.component.menu';
    case COMPONENT_PROP_MENU = 'ext.menu.component.prop_menu';
    case COMPONENT_PROP_ORIENTATION = 'ext.menu.component.prop_orientation';

    case ROUTE_ADMIN_INDEX = 'ext.menu.route.admin_index';
    case ROUTE_ADMIN_STORE = 'ext.menu.route.admin_store';
    case ROUTE_ADMIN_EDIT = 'ext.menu.route.admin_edit';
    case ROUTE_ADMIN_RENAME = 'ext.menu.route.admin_rename';
    case ROUTE_ADMIN_DELETE = 'ext.menu.route.admin_delete';
    case ROUTE_ADMIN_ITEM_STORE = 'ext.menu.route.admin_item_store';
    case ROUTE_ADMIN_ITEM_UPDATE = 'ext.menu.route.admin_item_update';
    case ROUTE_ADMIN_ITEM_MOVE = 'ext.menu.route.admin_item_move';
    case ROUTE_ADMIN_ITEM_DELETE = 'ext.menu.route.admin_item_delete';
    public function label(): string
    {
        return $this->value;
    }
}
