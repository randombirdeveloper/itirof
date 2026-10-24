<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ConfessionTable: string
{
    case SETTINGS = 'cf_settings';
    case SETTING_TRANSLATIONS = 'cf_setting_translations';
    case CATEGORIES = 'cf_categories';
    case CATEGORY_TRANSLATIONS = 'cf_category_translations';
    case AUTHOR_ROLES = 'cf_author_roles';
    case AUTHOR_ROLE_TRANSLATIONS = 'cf_author_role_translations';
    case TAGS = 'cf_tags';
    case CONFESSIONS = 'cf_confessions';
    case CONFESSION_TAGS = 'cf_confession_tags';
    case COMMENTS = 'cf_comments';
    case REACTIONS = 'cf_reactions';
    case APPEALS = 'cf_appeals';
    case FAQS = 'cf_faqs';
    case FAQ_TRANSLATIONS = 'cf_faq_translations';
    case KVKK_MATRIX_ROWS = 'cf_kvkk_matrix_rows';
    case KVKK_MATRIX_TRANSLATIONS = 'cf_kvkk_matrix_translations';

    public function label(): string
    {
        return $this->value;
    }
}
