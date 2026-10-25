<?php

declare(strict_types=1);

namespace Extensions\Franchise\Enums;

enum FranchiseColumn: string
{
    case SUBDOMAIN = 'subdomain';
    case TABLE_PREFIX = 'table_prefix';
    case TITLE = 'title';
    case DESCRIPTION = 'description';
    case OWNER_USER_ID = 'owner_user_id';
    case OWNER_EMAIL = 'owner_email';
    case STATUS = 'status';
    case PROVISIONING_STEP = 'provisioning_step';
    case CLOSED_AT = 'closed_at';
    case APPLICANT_NAME = 'applicant_name';
    case APPLICANT_EMAIL = 'applicant_email';
    case MESSAGE = 'message';
    case IP_HASH = 'ip_hash';
    case REVIEWED_BY = 'reviewed_by';
    case SITE_ID = 'site_id';
    case OPERATOR_USER_ID = 'operator_user_id';
    case TOKEN_HASH = 'token_hash';
    case EXPIRES_AT = 'expires_at';
    case USED_AT = 'used_at';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';

    public function label(): string
    {
        return $this->value;
    }
}
