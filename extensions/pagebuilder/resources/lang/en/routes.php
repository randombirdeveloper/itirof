<?php

declare(strict_types=1);

return [
    'ext.pagebuilder.route.admin_index' => 'pagebuilder',
    'ext.pagebuilder.route.admin_store' => 'pagebuilder/store',
    'ext.pagebuilder.route.admin_editor' => 'pagebuilder/{id}',
    'ext.pagebuilder.route.admin_node_add' => 'pagebuilder/{id}/nodes',
    'ext.pagebuilder.route.admin_node_update' => 'pagebuilder/{id}/nodes/{nodeId}/update',
    'ext.pagebuilder.route.admin_node_move' => 'pagebuilder/{id}/nodes/move',
    'ext.pagebuilder.route.admin_node_delete' => 'pagebuilder/{id}/nodes/{nodeId}/delete',
    'ext.pagebuilder.route.admin_draft_save' => 'pagebuilder/{id}/draft',
    'ext.pagebuilder.route.admin_publish' => 'pagebuilder/{id}/publish',
    'ext.pagebuilder.route.admin_rollback' => 'pagebuilder/{id}/rollback',
    'ext.pagebuilder.route.admin_versions' => 'pagebuilder/{id}/versions',
    'ext.pagebuilder.route.admin_preview' => 'pagebuilder/{id}/preview',
];
