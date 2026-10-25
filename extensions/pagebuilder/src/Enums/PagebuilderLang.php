<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Enums;

enum PagebuilderLang: string
{
    case UI_TITLE = 'ext.pagebuilder.ui.title';
    case UI_CREATE_SLOT = 'ext.pagebuilder.ui.create_slot';
    case UI_SLOT = 'ext.pagebuilder.ui.slot';
    case UI_EDITOR = 'ext.pagebuilder.ui.editor';
    case UI_PALETTE = 'ext.pagebuilder.ui.palette';
    case UI_ADD_NODE = 'ext.pagebuilder.ui.add_node';
    case UI_UPDATE_PROPS = 'ext.pagebuilder.ui.update_props';
    case UI_MOVE_NODE = 'ext.pagebuilder.ui.move_node';
    case UI_DELETE_NODE = 'ext.pagebuilder.ui.delete_node';
    case UI_SAVE_DRAFT = 'ext.pagebuilder.ui.save_draft';
    case UI_PUBLISH = 'ext.pagebuilder.ui.publish';
    case UI_ROLLBACK = 'ext.pagebuilder.ui.rollback';
    case UI_VERSIONS = 'ext.pagebuilder.ui.versions';
    case UI_PREVIEW = 'ext.pagebuilder.ui.preview';
    case UI_NOTE = 'ext.pagebuilder.ui.note';
    case UI_MISSING_COMPONENTS_BANNER = 'ext.pagebuilder.ui.missing_components_banner';
    case UI_DND_MOVED = 'ext.pagebuilder.ui.dnd_moved';
    case UI_DND_REJECTED = 'ext.pagebuilder.ui.dnd_rejected';
    case LOG_MISSING_COMPONENT = 'ext.pagebuilder.ui.log_missing_component';

    case ERROR_NOT_FOUND = 'ext.pagebuilder.error.not_found';
    case ERROR_INVALID_SLOT = 'ext.pagebuilder.error.invalid_slot';
    case ERROR_SLOT_TAKEN = 'ext.pagebuilder.error.slot_taken';
    case ERROR_TREE_TOO_LARGE = 'ext.pagebuilder.error.tree_too_large';
    case ERROR_TOO_MANY_NODES = 'ext.pagebuilder.error.too_many_nodes';
    case ERROR_MAX_DEPTH = 'ext.pagebuilder.error.max_depth';
    case ERROR_INVALID_NODE = 'ext.pagebuilder.error.invalid_node';
    case ERROR_DUPLICATE_NODE_ID = 'ext.pagebuilder.error.duplicate_node_id';
    case ERROR_UNKNOWN_COMPONENT = 'ext.pagebuilder.error.unknown_component';
    case ERROR_CHILD_NOT_ACCEPTED = 'ext.pagebuilder.error.child_not_accepted';
    case ERROR_INVALID_PROP = 'ext.pagebuilder.error.invalid_prop';
    case ERROR_CYCLE = 'ext.pagebuilder.error.cycle';
    case ERROR_VERSION_NOT_FOUND = 'ext.pagebuilder.error.version_not_found';

    case COMPONENT_CONTAINER_LABEL = 'ext.pagebuilder.component.container_label';
    case COMPONENT_ROW_LABEL = 'ext.pagebuilder.component.row_label';
    case COMPONENT_COLUMN_LABEL = 'ext.pagebuilder.component.column_label';
    case COMPONENT_SECTION_LABEL = 'ext.pagebuilder.component.section_label';
    case PROP_WIDTH_LABEL = 'ext.pagebuilder.component.prop_width';
    case PROP_GAP_LABEL = 'ext.pagebuilder.component.prop_gap';
    case PROP_SPAN_LABEL = 'ext.pagebuilder.component.prop_span';
    case PROP_TAG_LABEL = 'ext.pagebuilder.component.prop_tag';

    case ROUTE_ADMIN_INDEX = 'ext.pagebuilder.route.admin_index';
    case ROUTE_ADMIN_STORE = 'ext.pagebuilder.route.admin_store';
    case ROUTE_ADMIN_EDITOR = 'ext.pagebuilder.route.admin_editor';
    case ROUTE_ADMIN_NODE_ADD = 'ext.pagebuilder.route.admin_node_add';
    case ROUTE_ADMIN_NODE_UPDATE = 'ext.pagebuilder.route.admin_node_update';
    case ROUTE_ADMIN_NODE_MOVE = 'ext.pagebuilder.route.admin_node_move';
    case ROUTE_ADMIN_NODE_DELETE = 'ext.pagebuilder.route.admin_node_delete';
    case ROUTE_ADMIN_SAVE_DRAFT = 'ext.pagebuilder.route.admin_draft_save';
    case ROUTE_ADMIN_PUBLISH = 'ext.pagebuilder.route.admin_publish';
    case ROUTE_ADMIN_ROLLBACK = 'ext.pagebuilder.route.admin_rollback';
    case ROUTE_ADMIN_VERSIONS = 'ext.pagebuilder.route.admin_versions';
    case ROUTE_ADMIN_PREVIEW = 'ext.pagebuilder.route.admin_preview';
    public function label(): string
    {
        return $this->value;
    }
}
