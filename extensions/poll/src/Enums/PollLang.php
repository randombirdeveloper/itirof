<?php

declare(strict_types=1);

namespace Extensions\Poll\Enums;

enum PollLang: string
{
    case UI_TITLE = 'ext.poll.ui.title';
    case UI_SUBTITLE = 'ext.poll.ui.subtitle';
    case TABLE_POLLS = 'ext.poll.tables.polls';
    case TABLE_POLL_TRANSLATIONS = 'ext.poll.tables.poll_translations';
    case TABLE_POLL_OPTIONS = 'ext.poll.tables.poll_options';
    case TABLE_POLL_OPTION_TRANSLATIONS = 'ext.poll.tables.poll_option_translations';
    case TABLE_POLL_VOTES = 'ext.poll.tables.poll_votes';
    case PLACEMENT_SIDEBAR = 'ext.poll.placement.sidebar';
    case PLACEMENT_FORUM = 'ext.poll.placement.forum';
    case PLACEMENT_BOTH = 'ext.poll.placement.both';
    case SCOPE_ALL = 'ext.poll.scope.all';
    case SCOPE_HOME = 'ext.poll.scope.home';
    case SCOPE_SUBMIT = 'ext.poll.scope.submit';
    case SCOPE_DETAIL = 'ext.poll.scope.detail';
    case SCOPE_APPEAL = 'ext.poll.scope.appeal';
    case SCOPE_KVKK = 'ext.poll.scope.kvkk';
    case STATUS_ACTIVE = 'ext.poll.status.active';
    case STATUS_CLOSED = 'ext.poll.status.closed';
    case STATUS_DRAFT = 'ext.poll.status.draft';
    case PERM_VIEW = 'ext.poll.permissions.view';
    case PERM_MANAGE = 'ext.poll.permissions.manage';
    case ROUTE_VOTE = 'ext.poll.route.vote';
    case ROUTE_ADMIN_INDEX = 'ext.poll.route.admin_index';
    case ROUTE_ADMIN_STORE = 'ext.poll.route.admin_store';
    case ROUTE_ADMIN_STATUS = 'ext.poll.route.admin_status';
    case ROUTE_ADMIN_DELETE = 'ext.poll.route.admin_delete';
    case OPTION_LATEST = 'ext.poll.options.latest';
    case ERROR_POLL_NOT_FOUND = 'ext.poll.errors.not_found';
    case ERROR_POLL_CLOSED = 'ext.poll.errors.closed';
    case ERROR_INVALID_OPTION = 'ext.poll.errors.invalid_option';
    case ERROR_ALREADY_VOTED = 'ext.poll.errors.already_voted';
    case ERROR_INSUFFICIENT_OPTIONS = 'ext.poll.errors.insufficient_options';
    case MSG_VOTE_RECORDED = 'ext.poll.messages.vote_recorded';
    case MSG_POLL_CREATED = 'ext.poll.messages.poll_created';
    case MSG_POLL_UPDATED = 'ext.poll.messages.poll_updated';
    case MSG_POLL_DELETED = 'ext.poll.messages.poll_deleted';

    public function label(): string
    {
        return $this->value;
    }
}
