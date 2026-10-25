<?php

declare(strict_types=1);

return [
    'pagebuilder' => [
        'ui' => [
            'title' => 'Pagebuilder Layouts',
            'create_slot' => 'Create Layout Slot',
            'slot' => 'Slot Name',
            'editor' => 'Layout Editor',
            'palette' => 'Component Palette',
            'add_node' => 'Add Component',
            'update_props' => 'Update Properties',
            'move_node' => 'Move Component',
            'delete_node' => 'Delete Component',
            'save_draft' => 'Save Draft',
            'publish' => 'Publish Layout',
            'rollback' => 'Rollback Version',
            'versions' => 'Version History',
            'preview' => 'Preview Draft',
            'note' => 'Version Note',
            'missing_components_banner' => 'Some components in this layout are not provided by the active theme and will be skipped on render.',
            'dnd_moved' => 'Component moved.',
            'dnd_rejected' => 'Move rejected; previous order restored.',
            'log_missing_component' => 'Missing pagebuilder component skipped during render.',
        ],
        'error' => [
            'not_found' => 'The requested layout could not be found.',
            'invalid_slot' => 'Invalid slot name.',
            'slot_taken' => 'A layout for this slot already exists.',
            'tree_too_large' => 'Layout tree exceeds the 512 KB size limit.',
            'too_many_nodes' => 'Layout tree exceeds the 300-node limit.',
            'max_depth' => 'Layout tree exceeds the maximum depth of 8.',
            'invalid_node' => 'Invalid layout node format.',
            'duplicate_node_id' => 'Duplicate node identifier in layout tree.',
            'unknown_component' => 'Unknown component type in layout tree.',
            'child_not_accepted' => 'Parent component does not accept this child component type.',
            'invalid_prop' => 'Invalid component property value.',
            'cycle' => 'Cannot move a component into its own descendant.',
            'version_not_found' => 'The requested layout version could not be found.',
        ],
        'component' => [
            'container_label' => 'Container',
            'row_label' => 'Row',
            'column_label' => 'Column',
            'section_label' => 'Section',
            'prop_width' => 'Container Width',
            'prop_gap' => 'Grid Gap',
            'prop_span' => 'Column Span',
            'prop_tag' => 'HTML Tag',
        ],
    ],
];
