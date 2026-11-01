<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ConfessionRoute: string
{
    case ROOT = 'confession.root';
    case LOCALE_ROOT = 'confession.locale_root';
    case HOME = 'confession.home';
    case SUBMIT = 'confession.submit';
    case DETAIL = 'confession.detail';
    case APPEAL = 'confession.appeal';
    case KVKK = 'confession.kvkk';
    case BOOKMARKS = 'confession.bookmarks';
    case ACTION_STORE = 'confession.action.store';
    case ACTION_COMMENT = 'confession.action.comment';
    case ACTION_REACT = 'confession.action.react';
    case ACTION_APPEAL = 'confession.action.appeal';
    case ACTION_APPEAL_STATUS = 'confession.action.appeal_status';
    case ADMIN_INDEX = 'confession.admin.index';
    case ADMIN_CONFESSION_STATUS = 'confession.admin.confession_status';
    case ADMIN_CONFESSION_DELETE = 'confession.admin.confession_delete';
    case ADMIN_COMMENT_STATUS = 'confession.admin.comment_status';
    case ADMIN_COMMENT_DELETE = 'confession.admin.comment_delete';
    case ADMIN_APPEAL_STATUS = 'confession.admin.appeal_status';
    case ADMIN_APPEAL_DELETE = 'confession.admin.appeal_delete';
    case ADMIN_SETTINGS_UPDATE = 'confession.admin.settings_update';
    case ADMIN_BULK_MODERATE = 'confession.admin.bulk_moderate';

    public function label(): string
    {
        return $this->value;
    }
}
