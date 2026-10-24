<?php

declare(strict_types=1);

return [
    'menu' => [
        'ui' => [
            'title' => 'Menu Manager',
            'heading' => 'Menus',
            'slug_label' => 'Menu Slug',
            'create_button' => 'Create Menu',
            'rename_button' => 'Rename Menu',
            'delete_button' => 'Delete Menu',
            'add_item_button' => 'Add Menu Item',
            'save_item_button' => 'Save Item',
            'move_up' => 'Move Up',
            'move_down' => 'Move Down',
            'move_in' => 'Indent Into Previous Sibling',
            'move_out' => 'Outdent To Parent Level',
            'target_type' => 'Target Type',
            'target_value' => 'Target Value',
            'item_label' => 'Item Label',
            'empty' => 'No menu items defined.',
        ],
        'error' => [
            'not_found' => 'The requested menu or menu item was not found.',
            'invalid_slug' => 'The menu slug format is invalid.',
            'duplicate_slug' => 'A menu with the slug :slug already exists.',
            'cycle_detected' => 'Moving this menu item would create a hierarchy cycle.',
            'max_depth' => 'Menu hierarchy cannot exceed the maximum depth of :max.',
            'invalid_target' => 'The menu item target is invalid or not permitted.',
            'invalid_move' => 'The requested menu item move cannot be performed.',
        ],
        'component' => [
            'menu' => 'Navigation Menu',
            'prop_menu' => 'Menu',
            'prop_orientation' => 'Orientation',
        ],
        'route' => [
            'admin_index' => 'admin/menus',
            'admin_store' => 'admin/menus/store',
            'admin_edit' => 'admin/menus/{id}',
            'admin_rename' => 'admin/menus/{id}/rename',
            'admin_delete' => 'admin/menus/{id}/delete',
            'admin_item_store' => 'admin/menus/{id}/items',
            'admin_item_update' => 'admin/menus/{id}/items/{item_id}/update',
            'admin_item_move' => 'admin/menus/{id}/items/{item_id}/move',
            'admin_item_delete' => 'admin/menus/{id}/items/{item_id}/delete',
        ],
    ],
];
