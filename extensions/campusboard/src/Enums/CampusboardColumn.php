<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Enums;

enum CampusboardColumn: string
{
    case ID = 'id';
    case LISTING_ID = 'listing_id';
    case BOARD_TYPE = 'board_type';
    case TITLE = 'title';
    case DESCRIPTION = 'description';
    case LOCATION = 'location';
    case AUTHOR_ALIAS = 'author_alias';
    case MESSAGE_TEXT = 'message_text';
    case IS_RESOLVED = 'is_resolved';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
