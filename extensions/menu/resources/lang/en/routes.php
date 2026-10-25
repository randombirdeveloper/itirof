<?php

declare(strict_types=1);

return [
    'ext.menu.route.admin_index' => 'menus',
    'ext.menu.route.admin_store' => 'menus/store',
    'ext.menu.route.admin_edit' => 'menus/{id}',
    'ext.menu.route.admin_rename' => 'menus/{id}/rename',
    'ext.menu.route.admin_delete' => 'menus/{id}/delete',
    'ext.menu.route.admin_item_store' => 'menus/{id}/items',
    'ext.menu.route.admin_item_update' => 'menus/{id}/items/{item_id}/update',
    'ext.menu.route.admin_item_move' => 'menus/{id}/items/{item_id}/move',
    'ext.menu.route.admin_item_delete' => 'menus/{id}/items/{item_id}/delete',
];
