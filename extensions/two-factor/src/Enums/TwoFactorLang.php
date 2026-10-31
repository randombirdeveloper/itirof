<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Enums;

enum TwoFactorLang: string
{
    case ADMIN_NAV = 'ext.twofactor.admin_nav';
    case ADMIN_TITLE = 'ext.twofactor.admin_title';
    case ADMIN_SUBTITLE = 'ext.twofactor.admin_subtitle';
    case WIDGET_ENROLLED = 'ext.twofactor.widget_enrolled';
    case ROUTE_CHALLENGE = 'ext.twofactor.route.challenge';
    case ROUTE_VERIFY = 'ext.twofactor.route.verify';
    case ROUTE_ENROLL = 'ext.twofactor.route.enroll';
    case ROUTE_DISABLE = 'ext.twofactor.route.disable';
    case ROUTE_ADMIN_INDEX = 'ext.twofactor.route.admin_index';
    case ROUTE_ADMIN_SETTINGS = 'ext.twofactor.route.admin_settings';
    case ROUTE_ADMIN_RESET_USER = 'ext.twofactor.route.admin_reset_user';
    case CHALLENGE_TITLE = 'ext.twofactor.challenge_title';
    case CHALLENGE_SUBTITLE = 'ext.twofactor.challenge_subtitle';
    case CODE_LABEL = 'ext.twofactor.code_label';
    case VERIFY_SUBMIT = 'ext.twofactor.verify_submit';
    case ENROLL_SUBMIT = 'ext.twofactor.enroll_submit';
    case DISABLE_SUBMIT = 'ext.twofactor.disable_submit';
    case SETTINGS_TITLE = 'ext.twofactor.settings_title';
    case ISSUER_LABEL = 'ext.twofactor.issuer_label';
    case REQUIRE_ADMINS_LABEL = 'ext.twofactor.require_admins_label';
    case OPTION_NO = 'ext.twofactor.option_no';
    case OPTION_YES = 'ext.twofactor.option_yes';
    case RECOVERY_COUNT_LABEL = 'ext.twofactor.recovery_count_label';
    case SAVE_SETTINGS = 'ext.twofactor.save_settings';
    case RESET_USER_TITLE = 'ext.twofactor.reset_user_title';
    case USER_ID_LABEL = 'ext.twofactor.user_id_label';
    case RESET_SUBMIT = 'ext.twofactor.reset_submit';
    case ENROLLED_USERS_TITLE = 'ext.twofactor.enrolled_users_title';
    case EMPTY_STATE = 'ext.twofactor.empty_state';
    case FLASH_VERIFIED = 'ext.twofactor.flash_verified';
    case FLASH_ENROLLED = 'ext.twofactor.flash_enrolled';
    case FLASH_DISABLED = 'ext.twofactor.flash_disabled';
    case FLASH_SETTINGS_SAVED = 'ext.twofactor.flash_settings_saved';
    case FLASH_USER_RESET = 'ext.twofactor.flash_user_reset';
    case ERROR_INVALID_CODE = 'ext.twofactor.error_invalid_code';

    public function label(): string
    {
        return $this->value;
    }
}
