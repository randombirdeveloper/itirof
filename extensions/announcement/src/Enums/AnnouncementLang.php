<?php

declare(strict_types=1);

namespace Extensions\Announcement\Enums;

enum AnnouncementLang: string
{
    case ROUTE_ADMIN_INDEX = 'ext.announcement.route.admin.index';
    case ROUTE_ADMIN_STORE = 'ext.announcement.route.admin.store';
    case ROUTE_ADMIN_STATUS = 'ext.announcement.route.admin.status';
    case ROUTE_ADMIN_DELETE = 'ext.announcement.route.admin.delete';

    case ADMIN_NAV_LABEL = 'ext.announcement.admin.nav_label';
    case ADMIN_TITLE = 'ext.announcement.admin.title';
    case ADMIN_SUBTITLE = 'ext.announcement.admin.subtitle';
    case MSG_CREATED = 'ext.announcement.msg.created';
    case MSG_UPDATED = 'ext.announcement.msg.updated';
    case MSG_DELETED = 'ext.announcement.msg.deleted';

    public function label(): string
    {
        return $this->value;
    }
}
