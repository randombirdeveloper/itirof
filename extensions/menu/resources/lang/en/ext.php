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
            'edit_button' => 'Edit Menu',
            'items_heading' => 'Menu Hierarchy & Items',
            'empty' => 'No menu items defined.',
        ],
        'slugs' => [
            'primary' => 'Primary Header Navigation',
            'header' => 'Top Header Menu',
            'header-main' => 'Main Header Navigation',
            'footer' => 'Footer Links Menu',
            'footer-sections' => 'Footer Sections Menu',
            'footer-legal' => 'Footer Legal & KVKK Menu',
            'footer-contact' => 'Footer Takedown & Contact Menu',
            'sidebar' => 'Sidebar Navigation Menu',
            'mobile' => 'Mobile Quick Menu',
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
    ],
];
