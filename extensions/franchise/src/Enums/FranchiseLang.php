<?php

declare(strict_types=1);

namespace Extensions\Franchise\Enums;

enum FranchiseLang: string
{
    case DESCRIPTION = 'ext.franchise.description';
    case ADMIN_NAV = 'ext.franchise.admin_nav';
    case ADMIN_TITLE = 'ext.franchise.admin_title';
    case ADMIN_SUBTITLE = 'ext.franchise.admin_subtitle';
    case SETUP_TITLE = 'ext.franchise.setup_title';
    case SETUP_PROMPT = 'ext.franchise.setup_prompt';
    case MODE_GENERAL_HUB = 'ext.franchise.mode.general_hub';
    case MODE_DIRECTORY_ONLY = 'ext.franchise.mode.directory_only';
    case ROOT_DOMAIN_LABEL = 'ext.franchise.root_domain_label';
    case ALLOW_APPLICATIONS_LABEL = 'ext.franchise.allow_applications_label';
    case SAVE_SETUP = 'ext.franchise.save_setup';
    case CREATE_SITE_TITLE = 'ext.franchise.create_site_title';
    case SUBDOMAIN_LABEL = 'ext.franchise.subdomain_label';
    case SUBDOMAIN_PLACEHOLDER = 'ext.franchise.subdomain_placeholder';
    case TITLE_LABEL = 'ext.franchise.title_label';
    case TITLE_PLACEHOLDER = 'ext.franchise.title_placeholder';
    case DESCRIPTION_LABEL = 'ext.franchise.description_label';
    case OWNER_EMAIL_LABEL = 'ext.franchise.owner_email_label';
    case OWNER_PASSWORD_LABEL = 'ext.franchise.owner_password_label';
    case CREATE_SITE_SUBMIT = 'ext.franchise.create_site_submit';
    case SITES_LIST_TITLE = 'ext.franchise.sites_list_title';
    case APPLICATIONS_TITLE = 'ext.franchise.applications_title';
    case DIRECTORY_TITLE = 'ext.franchise.directory_title';
    case DIRECTORY_SUBTITLE = 'ext.franchise.directory_subtitle';
    case APPLY_TITLE = 'ext.franchise.apply_title';
    case APPLICANT_NAME_LABEL = 'ext.franchise.applicant_name_label';
    case APPLICANT_EMAIL_LABEL = 'ext.franchise.applicant_email_label';
    case MESSAGE_LABEL = 'ext.franchise.message_label';
    case APPLY_SUBMIT = 'ext.franchise.apply_submit';
    case VISIT_COMMUNITY = 'ext.franchise.visit_community';
    case MANAGE_SSO = 'ext.franchise.manage_sso';
    case SUSPEND_BTN = 'ext.franchise.suspend_btn';
    case ACTIVATE_BTN = 'ext.franchise.activate_btn';
    case CLOSE_BTN = 'ext.franchise.close_btn';
    case APPROVE_BTN = 'ext.franchise.approve_btn';
    case REJECT_BTN = 'ext.franchise.reject_btn';
    case UPDATE_BTN = 'ext.franchise.update_btn';
    case DELETE_BTN = 'ext.franchise.delete_btn';
    case STATUS_PROVISIONING = 'ext.franchise.status.provisioning';
    case STATUS_ACTIVE = 'ext.franchise.status.active';
    case STATUS_SUSPENDED = 'ext.franchise.status.suspended';
    case STATUS_CLOSED = 'ext.franchise.status.closed';
    case STATUS_FAILED = 'ext.franchise.status.failed';
    case APP_STATUS_PENDING = 'ext.franchise.app_status.pending';
    case APP_STATUS_APPROVED = 'ext.franchise.app_status.approved';
    case APP_STATUS_REJECTED = 'ext.franchise.app_status.rejected';
    case MSG_SETUP_SAVED = 'ext.franchise.msg.setup_saved';
    case MSG_SITE_CREATED = 'ext.franchise.msg.site_created';
    case MSG_SITE_UPDATED = 'ext.franchise.msg.site_updated';
    case MSG_SITE_DELETED = 'ext.franchise.msg.site_deleted';
    case MSG_STATUS_UPDATED = 'ext.franchise.msg.status_updated';
    case MSG_APPLICATION_SUBMITTED = 'ext.franchise.msg.application_submitted';
    case MSG_APPLICATION_REVIEWED = 'ext.franchise.msg.application_reviewed';
    case MSG_APPLICATION_DELETED = 'ext.franchise.msg.application_deleted';
    case MSG_SSO_AUTHENTICATED = 'ext.franchise.msg.sso_authenticated';
    case ERR_SUBDOMAIN_INVALID = 'ext.franchise.err.subdomain_invalid';
    case ERR_SUBDOMAIN_TAKEN = 'ext.franchise.err.subdomain_taken';
    case ERR_APPLICATIONS_DISABLED = 'ext.franchise.err.applications_disabled';
    case ERR_SITE_NOT_FOUND = 'ext.franchise.err.site_not_found';
    case ERR_SITE_SUSPENDED = 'ext.franchise.err.site_suspended';
    case ERR_SITE_CLOSED = 'ext.franchise.err.site_closed';
    case ERR_SSO_INVALID = 'ext.franchise.err.sso_invalid';
    case ROUTE_DIRECTORY = 'ext.franchise.route.directory';
    case ROUTE_APPLY = 'ext.franchise.route.apply';
    case ROUTE_SSO_CONSUME = 'ext.franchise.route.sso_consume';
    case ROUTE_ADMIN_INDEX = 'ext.franchise.route.admin_index';
    case ROUTE_ADMIN_SETUP = 'ext.franchise.route.admin_setup';
    case ROUTE_ADMIN_SITE_STORE = 'ext.franchise.route.admin_site_store';
    case ROUTE_ADMIN_SITE_UPDATE = 'ext.franchise.route.admin_site_update';
    case ROUTE_ADMIN_SITE_DELETE = 'ext.franchise.route.admin_site_delete';
    case ROUTE_ADMIN_SITE_STATUS = 'ext.franchise.route.admin_site_status';
    case ROUTE_ADMIN_APPLICATION_REVIEW = 'ext.franchise.route.admin_application_review';
    case ROUTE_ADMIN_APPLICATION_DELETE = 'ext.franchise.route.admin_application_delete';
    case ROUTE_ADMIN_SSO = 'ext.franchise.route.admin_sso';

    public function label(): string
    {
        return $this->value;
    }
}
