<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Enums;

enum PagebuilderRoute: string
{
    case ADMIN_INDEX = 'ext.pagebuilder.admin.index';
    case ADMIN_STORE = 'ext.pagebuilder.admin.store';
    case ADMIN_EDITOR = 'ext.pagebuilder.admin.editor';
    case ADMIN_NODE_ADD = 'ext.pagebuilder.admin.node.add';
    case ADMIN_NODE_UPDATE = 'ext.pagebuilder.admin.node.update';
    case ADMIN_NODE_MOVE = 'ext.pagebuilder.admin.node.move';
    case ADMIN_NODE_DELETE = 'ext.pagebuilder.admin.node.delete';
    case ADMIN_SAVE_DRAFT = 'ext.pagebuilder.admin.draft.save';
    case ADMIN_PUBLISH = 'ext.pagebuilder.admin.publish';
    case ADMIN_ROLLBACK = 'ext.pagebuilder.admin.rollback';
    case ADMIN_VERSIONS = 'ext.pagebuilder.admin.versions';
    case ADMIN_PREVIEW = 'ext.pagebuilder.admin.preview';
    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-table-columns';
    }
}
