<?php

declare(strict_types=1);

namespace Extensions\Report\Enums;

enum ReportLang: string
{
    case ADMIN_NAV_LABEL = 'ext.report.admin.nav_label';
    case ADMIN_TITLE = 'ext.report.admin.title';
    case ADMIN_SUBTITLE = 'ext.report.admin.subtitle';
    case ADMIN_CASES_TITLE = 'ext.report.admin.cases_title';
    case ADMIN_CATEGORIES_TITLE = 'ext.report.admin.categories_title';
    case ADMIN_CATEGORY_CREATE_TITLE = 'ext.report.admin.category_create_title';
    case ADMIN_SETTINGS_TITLE = 'ext.report.admin.settings_title';
    case ADMIN_ENABLED = 'ext.report.admin.enabled';
    case ADMIN_AUTO_HIDE_THRESHOLD = 'ext.report.admin.auto_hide_threshold';
    case ADMIN_SAVE_SETTINGS_BTN = 'ext.report.admin.save_settings_btn';
    case ADMIN_NAME_TR = 'ext.report.admin.name_tr';
    case ADMIN_NAME_EN = 'ext.report.admin.name_en';
    case ADMIN_DESC_TR = 'ext.report.admin.desc_tr';
    case ADMIN_DESC_EN = 'ext.report.admin.desc_en';
    case ADMIN_SEVERITY = 'ext.report.admin.severity';
    case ADMIN_CREATE_CATEGORY_BTN = 'ext.report.admin.create_category_btn';
    case ADMIN_ACTION_REMOVE_TARGET = 'ext.report.admin.action_remove_target';
    case ADMIN_ACTION_HOLD_TARGET = 'ext.report.admin.action_hold_target';
    case ADMIN_ACTION_RESOLVE = 'ext.report.admin.action_resolve';
    case ADMIN_ACTION_DISMISS = 'ext.report.admin.action_dismiss';
    case ADMIN_RESOLUTION_NOTE = 'ext.report.admin.resolution_note';
    case ADMIN_APPLY_BTN = 'ext.report.admin.apply_btn';
    case ADMIN_TOGGLE_BTN = 'ext.report.admin.toggle_btn';
    case ADMIN_DELETE_BTN = 'ext.report.admin.delete_btn';
    case ADMIN_ACTIVE = 'ext.report.admin.active';
    case ADMIN_INACTIVE = 'ext.report.admin.inactive';
    case PUBLIC_BUTTON_LABEL = 'ext.report.public.button_label';
    case PUBLIC_MODAL_TITLE = 'ext.report.public.modal_title';
    case PUBLIC_MODAL_SUBTITLE = 'ext.report.public.modal_subtitle';
    case PUBLIC_CATEGORY_LABEL = 'ext.report.public.category_label';
    case PUBLIC_DETAILS_LABEL = 'ext.report.public.details_label';
    case PUBLIC_DETAILS_PLACEHOLDER = 'ext.report.public.details_placeholder';
    case PUBLIC_SUBMIT_BTN = 'ext.report.public.submit_btn';
    case PUBLIC_CANCEL_BTN = 'ext.report.public.cancel_btn';
    case STATUS_OPEN = 'ext.report.status.open';
    case STATUS_RESOLVED = 'ext.report.status.resolved';
    case STATUS_DISMISSED = 'ext.report.status.dismissed';
    case MSG_SUBMITTED = 'ext.report.msg.submitted';
    case MSG_ALREADY_REPORTED = 'ext.report.msg.already_reported';
    case MSG_CASE_UPDATED = 'ext.report.msg.case_updated';
    case MSG_CASE_DELETED = 'ext.report.msg.case_deleted';
    case MSG_CATEGORY_CREATED = 'ext.report.msg.category_created';
    case MSG_CATEGORY_UPDATED = 'ext.report.msg.category_updated';
    case MSG_CATEGORY_DELETED = 'ext.report.msg.category_deleted';
    case MSG_SETTINGS_SAVED = 'ext.report.msg.settings_saved';
    case ROUTE_SUBMIT = 'ext.report.route.submit';
    case ROUTE_ADMIN_INDEX = 'ext.report.route.admin_index';
    case ROUTE_ADMIN_RESOLVE = 'ext.report.route.admin_resolve';
    case ROUTE_ADMIN_CASE_DELETE = 'ext.report.route.admin_case_delete';
    case ROUTE_ADMIN_CATEGORY_STORE = 'ext.report.route.admin_category_store';
    case ROUTE_ADMIN_CATEGORY_UPDATE = 'ext.report.route.admin_category_update';
    case ROUTE_ADMIN_CATEGORY_TOGGLE = 'ext.report.route.admin_category_toggle';
    case ROUTE_ADMIN_CATEGORY_DELETE = 'ext.report.route.admin_category_delete';
    case ROUTE_ADMIN_SETTINGS = 'ext.report.route.admin_settings';

    public function label(): string
    {
        return $this->value;
    }
}
