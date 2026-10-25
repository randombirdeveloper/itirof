<?php

declare(strict_types=1);

namespace Extensions\Announcement\Enums;

enum AnnouncementColumn: string
{
    case ID = 'id';
    case SLUG = 'slug';
    case VARIANT = 'variant';
    case PLACEMENT = 'placement';
    case PAGE_SCOPE = 'page_scope';
    case ICON_CLASS = 'icon_class';
    case IS_PINNED = 'is_pinned';
    case IS_DISMISSIBLE = 'is_dismissible';
    case STATUS = 'status';
    case SORT_ORDER = 'sort_order';
    case VERSION = 'version';
    case ANNOUNCEMENT_ID = 'announcement_id';
    case LOCALE = 'locale';
    case BADGE_LABEL = 'badge_label';
    case TITLE = 'title';
    case BODY = 'body';
    case CTA_LABEL = 'cta_label';
    case CTA_URL = 'cta_url';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
