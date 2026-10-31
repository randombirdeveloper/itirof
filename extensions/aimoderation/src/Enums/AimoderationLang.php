<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Enums;

enum AimoderationLang: string
{
    case ADMIN_NAV_LABEL = 'ext.aimoderation.admin.nav_label';
    case ADMIN_TITLE = 'ext.aimoderation.admin.title';
    case ADMIN_SUBTITLE = 'ext.aimoderation.admin.subtitle';
    case ADMIN_KEYS_TITLE = 'ext.aimoderation.admin.keys_title';
    case ADMIN_KEY_READY = 'ext.aimoderation.admin.key_ready';
    case ADMIN_KEY_MISSING = 'ext.aimoderation.admin.key_missing';
    case ADMIN_SETTINGS_TITLE = 'ext.aimoderation.admin.settings_title';
    case ADMIN_ENABLED = 'ext.aimoderation.admin.enabled';
    case ADMIN_PRIMARY_PROVIDER = 'ext.aimoderation.admin.primary_provider';
    case ADMIN_FALLBACK_PROVIDER = 'ext.aimoderation.admin.fallback_provider';
    case ADMIN_MODEL = 'ext.aimoderation.admin.model';
    case ADMIN_REJECT_THRESHOLD = 'ext.aimoderation.admin.reject_threshold';
    case ADMIN_REVIEW_THRESHOLD = 'ext.aimoderation.admin.review_threshold';
    case ADMIN_DAILY_CAP = 'ext.aimoderation.admin.daily_cap';
    case ADMIN_TIMEOUT = 'ext.aimoderation.admin.timeout';
    case ADMIN_FAILURE_POLICY = 'ext.aimoderation.admin.failure_policy';
    case ADMIN_EXECUTION_MODE = 'ext.aimoderation.admin.execution_mode';
    case MODE_SYNC = 'ext.aimoderation.mode.sync';
    case MODE_ASYNC = 'ext.aimoderation.mode.async';
    case ADMIN_SAVE_BTN = 'ext.aimoderation.admin.save_btn';
    case ADMIN_TEST_TITLE = 'ext.aimoderation.admin.test_title';
    case ADMIN_TEST_TEXT = 'ext.aimoderation.admin.test_text';
    case ADMIN_TEST_BTN = 'ext.aimoderation.admin.test_btn';
    case ADMIN_VERDICTS_TITLE = 'ext.aimoderation.admin.verdicts_title';
    case ADMIN_OVERRIDE_BTN = 'ext.aimoderation.admin.override_btn';
    case ADMIN_NONE = 'ext.aimoderation.admin.none';
    case PROVIDER_DEEPSEEK = 'ext.aimoderation.provider.deepseek';
    case PROVIDER_OPENAI = 'ext.aimoderation.provider.openai';
    case PROVIDER_XAI = 'ext.aimoderation.provider.xai';
    case PROVIDER_MISTRAL = 'ext.aimoderation.provider.mistral';
    case PROVIDER_ANTHROPIC = 'ext.aimoderation.provider.anthropic';
    case PROVIDER_GEMINI = 'ext.aimoderation.provider.gemini';
    case CATEGORY_SEXUAL = 'ext.aimoderation.category.sexual';
    case CATEGORY_SEXUAL_MINORS = 'ext.aimoderation.category.sexual_minors';
    case CATEGORY_HARASSMENT = 'ext.aimoderation.category.harassment';
    case CATEGORY_HATE = 'ext.aimoderation.category.hate';
    case CATEGORY_VIOLENCE = 'ext.aimoderation.category.violence';
    case CATEGORY_SELF_HARM = 'ext.aimoderation.category.self_harm';
    case CATEGORY_PERSONAL_DATA = 'ext.aimoderation.category.personal_data';
    case POLICY_PENDING = 'ext.aimoderation.policy.pending';
    case POLICY_ALLOW = 'ext.aimoderation.policy.allow';
    case POLICY_REJECT = 'ext.aimoderation.policy.reject';
    case MSG_SETTINGS_SAVED = 'ext.aimoderation.msg.settings_saved';
    case MSG_TEST_COMPLETED = 'ext.aimoderation.msg.test_completed';
    case ERROR_REJECTED = 'ext.aimoderation.error.rejected';
    case ROUTE_ADMIN_INDEX = 'ext.aimoderation.route.admin_index';
    case ROUTE_ADMIN_SETTINGS = 'ext.aimoderation.route.admin_settings';
    case ROUTE_ADMIN_TEST = 'ext.aimoderation.route.admin_test';
    case ROUTE_ADMIN_OVERRIDE = 'ext.aimoderation.route.admin_override';

    public function label(): string
    {
        return $this->value;
    }
}
