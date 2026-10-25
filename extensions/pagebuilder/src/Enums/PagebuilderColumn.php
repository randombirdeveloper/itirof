<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Enums;

enum PagebuilderColumn: string
{
    case ID = 'id';
    case SLOT = 'slot';
    case DRAFT_TREE = 'draft_tree';
    case PUBLISHED_VERSION_ID = 'published_version_id';
    case VERSION = 'version';
    case LAYOUT_ID = 'layout_id';
    case VERSION_NO = 'version_no';
    case TREE = 'tree';
    case CREATED_BY = 'created_by';
    case NOTE = 'note';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';
    public function label(): string
    {
        return $this->value;
    }
}
