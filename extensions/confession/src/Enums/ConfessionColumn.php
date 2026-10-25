<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ConfessionColumn: string
{
    case ID = 'id';
    case GROUP_KEY = 'group_key';
    case KEY_NAME = 'key_name';
    case VALUE_TYPE = 'value_type';
    case IS_TRANSLATABLE = 'is_translatable';
    case SETTING_ID = 'setting_id';
    case LOCALE = 'locale';
    case VALUE_TEXT = 'value_text';
    case SLUG = 'slug';
    case ICON_CLASS = 'icon_class';
    case ACCENT_VARIANT = 'accent_variant';
    case POSITION = 'position';
    case IS_ACTIVE = 'is_active';
    case CATEGORY_ID = 'category_id';
    case NAME = 'name';
    case DESCRIPTION = 'description';
    case ROLE_ID = 'role_id';
    case USAGE_COUNT = 'usage_count';
    case SERIAL_CODE = 'serial_code';
    case AUTHOR_ROLE_ID = 'author_role_id';
    case AUTHOR_ALIAS = 'author_alias';
    case TITLE = 'title';
    case EXCERPT = 'excerpt';
    case BODY = 'body';
    case IS_STORY = 'is_story';
    case STORY_MOOD = 'story_mood';
    case STORY_AVATAR_ICON = 'story_avatar_icon';
    case IS_FEATURED = 'is_featured';
    case IS_EDITOR_PICK = 'is_editor_pick';
    case POPULAR_PERIOD = 'popular_period';
    case VIEW_COUNT = 'view_count';
    case UPVOTE_COUNT = 'upvote_count';
    case COMMENT_COUNT = 'comment_count';
    case SHARE_COUNT = 'share_count';
    case STATUS = 'status';
    case MODERATED_BY = 'moderated_by';
    case PUBLISHED_AT = 'published_at';
    case CONFESSION_ID = 'confession_id';
    case TAG_ID = 'tag_id';
    case PARENT_ID = 'parent_id';
    case AUTHOR_BADGE = 'author_badge';
    case IS_OP_REPLY = 'is_op_reply';
    case TARGET_TYPE = 'target_type';
    case TARGET_ID = 'target_id';
    case REACTION_TYPE = 'reaction_type';
    case ACTOR_HASH = 'actor_hash';
    case TRACKING_CODE = 'tracking_code';
    case CONFESSION_REF = 'confession_ref';
    case TARGET_CONTENT_TYPE = 'target_content_type';
    case REASON = 'reason';
    case URGENCY_LEVEL = 'urgency_level';
    case REQUESTED_ACTION = 'requested_action';
    case NOTIFICATION_PREFERENCE = 'notification_preference';
    case APPLICANT_TYPE = 'applicant_type';
    case APPLICANT_FULL_NAME = 'applicant_full_name';
    case CONTACT_EMAIL = 'contact_email';
    case CONTACT_PHONE = 'contact_phone';
    case CONTENT_URL = 'content_url';
    case EVIDENCE_REFERENCE = 'evidence_reference';
    case DETAILS = 'details';
    case CONSENT_GIVEN = 'consent_given';
    case GOOD_FAITH_DECLARED = 'good_faith_declared';
    case FAQ_ID = 'faq_id';
    case QUESTION = 'question';
    case ANSWER = 'answer';
    case ROW_ID = 'row_id';
    case DATA_CATEGORY = 'data_category';
    case PURPOSE = 'purpose';
    case LEGAL_BASIS = 'legal_basis';
    case RETENTION_PERIOD = 'retention_period';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';
    case VERSION = 'version';

    public function label(): string
    {
        return $this->value;
    }
}
