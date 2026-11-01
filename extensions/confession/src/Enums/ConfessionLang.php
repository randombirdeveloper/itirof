<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ConfessionLang: string
{
    case UI_TITLE = 'ext.confession.ui.title';
    case ADMIN_NAV_LABEL = 'ext.confession.admin.nav_label';
    case ROUTE_HOME = 'ext.confession.route.home';
    case ROUTE_SUBMIT = 'ext.confession.route.submit';
    case ROUTE_DETAIL = 'ext.confession.route.detail';
    case ROUTE_APPEAL = 'ext.confession.route.appeal';
    case ROUTE_KVKK = 'ext.confession.route.kvkk';
    case ROUTE_BOOKMARKS = 'ext.confession.route.bookmarks';
    case ROUTE_ACTION_STORE = 'ext.confession.route.action_store';
    case ROUTE_ACTION_COMMENT = 'ext.confession.route.action_comment';
    case ROUTE_ACTION_REACT = 'ext.confession.route.action_react';
    case ROUTE_ACTION_APPEAL = 'ext.confession.route.action_appeal';
    case ROUTE_ACTION_APPEAL_STATUS = 'ext.confession.route.action_appeal_status';
    case ROUTE_ADMIN_INDEX = 'ext.confession.route.admin_index';
    case ROUTE_ADMIN_CONFESSION_STATUS = 'ext.confession.route.admin_confession_status';
    case ROUTE_ADMIN_CONFESSION_DELETE = 'ext.confession.route.admin_confession_delete';
    case ROUTE_ADMIN_COMMENT_STATUS = 'ext.confession.route.admin_comment_status';
    case ROUTE_ADMIN_COMMENT_DELETE = 'ext.confession.route.admin_comment_delete';
    case ROUTE_ADMIN_APPEAL_STATUS = 'ext.confession.route.admin_appeal_status';
    case ROUTE_ADMIN_APPEAL_DELETE = 'ext.confession.route.admin_appeal_delete';
    case ROUTE_ADMIN_SETTINGS_UPDATE = 'ext.confession.route.admin_settings_update';
    case ROUTE_ADMIN_BULK_MODERATE = 'ext.confession.route.admin_bulk_moderate';
    case PAGE_HOME_TITLE = 'ext.confession.page.home_title';
    case PAGE_SUBMIT_TITLE = 'ext.confession.page.submit_title';
    case PAGE_DETAIL_TITLE = 'ext.confession.page.detail_title';
    case PAGE_APPEAL_TITLE = 'ext.confession.page.appeal_title';
    case PAGE_KVKK_TITLE = 'ext.confession.page.kvkk_title';
    case PAGE_BOOKMARKS_TITLE = 'ext.confession.page.bookmarks_title';
    case PAGE_ADMIN_TITLE = 'ext.confession.page.admin_title';
    case STATUS_PENDING = 'ext.confession.status.pending';
    case STATUS_PUBLISHED = 'ext.confession.status.published';
    case STATUS_FEATURED = 'ext.confession.status.featured';
    case STATUS_REJECTED = 'ext.confession.status.rejected';
    case STATUS_REMOVED = 'ext.confession.status.removed';
    case APPEAL_STATUS_REVIEWING = 'ext.confession.appeal_status.reviewing';
    case APPEAL_STATUS_RESOLVED = 'ext.confession.appeal_status.resolved';
    case APPEAL_REASON_PERSONAL_DATA = 'ext.confession.appeal_reason.personal_data';
    case APPEAL_REASON_DEFAMATION = 'ext.confession.appeal_reason.defamation';
    case APPEAL_REASON_PRIVACY = 'ext.confession.appeal_reason.privacy';
    case APPEAL_REASON_COPYRIGHT = 'ext.confession.appeal_reason.copyright';
    case APPEAL_REASON_OTHER = 'ext.confession.appeal_reason.other';
    case APPEAL_TARGET_CONFESSION = 'ext.confession.appeal_target.confession';
    case APPEAL_TARGET_COMMENT = 'ext.confession.appeal_target.comment';
    case APPEAL_TARGET_STORY = 'ext.confession.appeal_target.story';
    case APPEAL_TARGET_POLL = 'ext.confession.appeal_target.poll';
    case APPEAL_URGENCY_NORMAL = 'ext.confession.appeal_urgency.normal';
    case APPEAL_URGENCY_HIGH = 'ext.confession.appeal_urgency.high';
    case APPEAL_URGENCY_CRITICAL = 'ext.confession.appeal_urgency.critical';
    case APPEAL_ACTION_FULL_REMOVAL = 'ext.confession.appeal_action.full_removal';
    case APPEAL_ACTION_ANONYMIZE_REDACT = 'ext.confession.appeal_action.anonymize_redact';
    case APPEAL_ACTION_CLOSE_COMMENTS = 'ext.confession.appeal_action.close_comments';
    case APPEAL_ACTION_CORRECT_INFO = 'ext.confession.appeal_action.correct_info';
    case APPEAL_NOTIFY_EMAIL_AND_CODE = 'ext.confession.appeal_notify.email_and_code';
    case APPEAL_NOTIFY_CODE_ONLY = 'ext.confession.appeal_notify.tracking_code_only';
    case APPLICANT_AUTHOR = 'ext.confession.applicant.author';
    case APPLICANT_AFFECTED_PERSON = 'ext.confession.applicant.affected_person';
    case APPLICANT_LEGAL_REP = 'ext.confession.applicant.legal_rep';
    case FAQ_GROUP_HOME = 'ext.confession.faq_group.home';
    case FAQ_GROUP_APPEAL = 'ext.confession.faq_group.appeal';
    case FAQ_GROUP_KVKK = 'ext.confession.faq_group.kvkk';
    case PERIOD_TODAY = 'ext.confession.period.today';
    case PERIOD_WEEK = 'ext.confession.period.week';
    case PERIOD_MONTH = 'ext.confession.period.month';
    case PERIOD_ALL = 'ext.confession.period.all';
    case CATEGORY_ALL = 'ext.confession.category.all';
    case MSG_CONFESSION_CREATED = 'ext.confession.msg.confession_created';
    case MSG_COMMENT_CREATED = 'ext.confession.msg.comment_created';
    case MSG_REACTION_TOGGLED = 'ext.confession.msg.reaction_toggled';
    case MSG_APPEAL_CREATED = 'ext.confession.msg.appeal_created';
    case MSG_APPEAL_STATUS_FOUND = 'ext.confession.msg.appeal_status_found';
    case MSG_CONFESSION_MODERATED = 'ext.confession.msg.confession_moderated';
    case MSG_CONFESSION_DELETED = 'ext.confession.msg.confession_deleted';
    case MSG_COMMENT_MODERATED = 'ext.confession.msg.comment_moderated';
    case MSG_COMMENT_DELETED = 'ext.confession.msg.comment_deleted';
    case MSG_APPEAL_MODERATED = 'ext.confession.msg.appeal_moderated';
    case MSG_APPEAL_DELETED = 'ext.confession.msg.appeal_deleted';
    case MSG_SETTING_UPDATED = 'ext.confession.msg.setting_updated';
    case MSG_BULK_MODERATED = 'ext.confession.msg.bulk_moderated';
    case ERROR_NOT_FOUND = 'ext.confession.error.not_found';
    case ERROR_INVALID_CATEGORY = 'ext.confession.error.invalid_category';
    case ERROR_INVALID_ROLE = 'ext.confession.error.invalid_role';
    case ERROR_INVALID_TARGET = 'ext.confession.error.invalid_target';
    case ERROR_CONSENT_REQUIRED = 'ext.confession.error.consent_required';

    public function label(): string
    {
        return $this->value;
    }
}
