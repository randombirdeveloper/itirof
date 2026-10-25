<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(ConfessionTable::SETTINGS)
            ->id(ConfessionColumn::ID)
            ->string(ConfessionColumn::GROUP_KEY, 64)
            ->string(ConfessionColumn::KEY_NAME, 128)
            ->unique(ConfessionColumn::KEY_NAME)
            ->string(ConfessionColumn::VALUE_TYPE, 32)
            ->boolean(ConfessionColumn::IS_TRANSLATABLE, true)
            ->timestamps()
            ->build();

        $schema->create(ConfessionTable::SETTING_TRANSLATIONS)
            ->id(ConfessionColumn::ID)
            ->foreignId(ConfessionColumn::SETTING_ID)
            ->string(ConfessionColumn::LOCALE, 16)
            ->longText(ConfessionColumn::VALUE_TEXT, true)
            ->unique(ConfessionColumn::SETTING_ID, ConfessionColumn::LOCALE)
            ->foreign(ConfessionColumn::SETTING_ID, ConfessionTable::SETTINGS)
            ->build();

        $schema->create(ConfessionTable::CATEGORIES)
            ->id(ConfessionColumn::ID)
            ->string(ConfessionColumn::SLUG, 64)
            ->unique(ConfessionColumn::SLUG)
            ->string(ConfessionColumn::ICON_CLASS, 64)
            ->string(ConfessionColumn::ACCENT_VARIANT, 32)
            ->int(ConfessionColumn::POSITION, 0)
            ->boolean(ConfessionColumn::IS_ACTIVE, true)
            ->timestamps()
            ->softDeletes()
            ->build();

        $schema->create(ConfessionTable::CATEGORY_TRANSLATIONS)
            ->id(ConfessionColumn::ID)
            ->foreignId(ConfessionColumn::CATEGORY_ID)
            ->string(ConfessionColumn::LOCALE, 16)
            ->string(ConfessionColumn::NAME, 128)
            ->nullableString(ConfessionColumn::DESCRIPTION, 255)
            ->unique(ConfessionColumn::CATEGORY_ID, ConfessionColumn::LOCALE)
            ->foreign(ConfessionColumn::CATEGORY_ID, ConfessionTable::CATEGORIES)
            ->build();

        $schema->create(ConfessionTable::AUTHOR_ROLES)
            ->id(ConfessionColumn::ID)
            ->string(ConfessionColumn::SLUG, 64)
            ->unique(ConfessionColumn::SLUG)
            ->string(ConfessionColumn::ICON_CLASS, 64)
            ->int(ConfessionColumn::POSITION, 0)
            ->timestamps()
            ->build();

        $schema->create(ConfessionTable::AUTHOR_ROLE_TRANSLATIONS)
            ->id(ConfessionColumn::ID)
            ->foreignId(ConfessionColumn::ROLE_ID)
            ->string(ConfessionColumn::LOCALE, 16)
            ->string(ConfessionColumn::NAME, 128)
            ->unique(ConfessionColumn::ROLE_ID, ConfessionColumn::LOCALE)
            ->foreign(ConfessionColumn::ROLE_ID, ConfessionTable::AUTHOR_ROLES)
            ->build();

        $schema->create(ConfessionTable::TAGS)
            ->id(ConfessionColumn::ID)
            ->string(ConfessionColumn::SLUG, 64)
            ->unique(ConfessionColumn::SLUG)
            ->string(ConfessionColumn::NAME, 128)
            ->int(ConfessionColumn::USAGE_COUNT, 0)
            ->timestamps()
            ->build();

        $schema->create(ConfessionTable::CONFESSIONS)
            ->id(ConfessionColumn::ID)
            ->string(ConfessionColumn::SERIAL_CODE, 32)
            ->unique(ConfessionColumn::SERIAL_CODE)
            ->string(ConfessionColumn::SLUG, 160)
            ->unique(ConfessionColumn::SLUG)
            ->foreignId(ConfessionColumn::CATEGORY_ID)
            ->foreignId(ConfessionColumn::AUTHOR_ROLE_ID)
            ->string(ConfessionColumn::AUTHOR_ALIAS, 128)
            ->nullableString(ConfessionColumn::TITLE, 255)
            ->string(ConfessionColumn::EXCERPT, 500)
            ->longText(ConfessionColumn::BODY)
            ->boolean(ConfessionColumn::IS_STORY, false)
            ->string(ConfessionColumn::STORY_MOOD, 32)
            ->string(ConfessionColumn::STORY_AVATAR_ICON, 64)
            ->boolean(ConfessionColumn::IS_FEATURED, false)
            ->boolean(ConfessionColumn::IS_EDITOR_PICK, false)
            ->string(ConfessionColumn::POPULAR_PERIOD, 32)
            ->int(ConfessionColumn::VIEW_COUNT, 0)
            ->int(ConfessionColumn::UPVOTE_COUNT, 0)
            ->int(ConfessionColumn::COMMENT_COUNT, 0)
            ->int(ConfessionColumn::SHARE_COUNT, 0)
            ->string(ConfessionColumn::STATUS, 32)
            ->foreignId(ConfessionColumn::MODERATED_BY, true)
            ->nullableString(ConfessionColumn::PUBLISHED_AT, 40)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->index(ConfessionColumn::STATUS, ConfessionColumn::PUBLISHED_AT)
            ->index(ConfessionColumn::CATEGORY_ID, ConfessionColumn::STATUS)
            ->index(ConfessionColumn::IS_STORY, ConfessionColumn::STATUS)
            ->index(ConfessionColumn::POPULAR_PERIOD, ConfessionColumn::UPVOTE_COUNT)
            ->foreign(ConfessionColumn::CATEGORY_ID, ConfessionTable::CATEGORIES, onDelete: 'RESTRICT')
            ->foreign(ConfessionColumn::AUTHOR_ROLE_ID, ConfessionTable::AUTHOR_ROLES, onDelete: 'RESTRICT')
            ->build();

        $schema->create(ConfessionTable::CONFESSION_TAGS)
            ->id(ConfessionColumn::ID)
            ->foreignId(ConfessionColumn::CONFESSION_ID)
            ->foreignId(ConfessionColumn::TAG_ID)
            ->unique(ConfessionColumn::CONFESSION_ID, ConfessionColumn::TAG_ID)
            ->foreign(ConfessionColumn::CONFESSION_ID, ConfessionTable::CONFESSIONS)
            ->foreign(ConfessionColumn::TAG_ID, ConfessionTable::TAGS)
            ->build();

        $schema->create(ConfessionTable::COMMENTS)
            ->id(ConfessionColumn::ID)
            ->foreignId(ConfessionColumn::CONFESSION_ID)
            ->foreignId(ConfessionColumn::PARENT_ID, true)
            ->string(ConfessionColumn::AUTHOR_ALIAS, 128)
            ->nullableString(ConfessionColumn::AUTHOR_BADGE, 64)
            ->boolean(ConfessionColumn::IS_OP_REPLY, false)
            ->text(ConfessionColumn::BODY)
            ->int(ConfessionColumn::UPVOTE_COUNT, 0)
            ->string(ConfessionColumn::STATUS, 32)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->index(ConfessionColumn::CONFESSION_ID, ConfessionColumn::STATUS)
            ->index(ConfessionColumn::PARENT_ID)
            ->foreign(ConfessionColumn::CONFESSION_ID, ConfessionTable::CONFESSIONS)
            ->build();

        $schema->create(ConfessionTable::REACTIONS)
            ->id(ConfessionColumn::ID)
            ->string(ConfessionColumn::TARGET_TYPE, 32)
            ->foreignId(ConfessionColumn::TARGET_ID)
            ->string(ConfessionColumn::REACTION_TYPE, 32)
            ->string(ConfessionColumn::ACTOR_HASH, 64)
            ->timestamps()
            ->unique(
                ConfessionColumn::TARGET_TYPE,
                ConfessionColumn::TARGET_ID,
                ConfessionColumn::REACTION_TYPE,
                ConfessionColumn::ACTOR_HASH,
            )
            ->build();

        $schema->create(ConfessionTable::APPEALS)
            ->id(ConfessionColumn::ID)
            ->string(ConfessionColumn::TRACKING_CODE, 64)
            ->unique(ConfessionColumn::TRACKING_CODE)
            ->string(ConfessionColumn::CONFESSION_REF, 128)
            ->string(ConfessionColumn::TARGET_CONTENT_TYPE, 32)
            ->string(ConfessionColumn::REASON, 32)
            ->string(ConfessionColumn::URGENCY_LEVEL, 32)
            ->string(ConfessionColumn::REQUESTED_ACTION, 32)
            ->string(ConfessionColumn::NOTIFICATION_PREFERENCE, 32)
            ->string(ConfessionColumn::APPLICANT_TYPE, 32)
            ->nullableString(ConfessionColumn::APPLICANT_FULL_NAME, 160)
            ->string(ConfessionColumn::CONTACT_EMAIL, 190)
            ->nullableString(ConfessionColumn::CONTACT_PHONE, 40)
            ->nullableString(ConfessionColumn::CONTENT_URL, 255)
            ->nullableString(ConfessionColumn::EVIDENCE_REFERENCE, 255)
            ->longText(ConfessionColumn::DETAILS)
            ->boolean(ConfessionColumn::CONSENT_GIVEN, true)
            ->boolean(ConfessionColumn::GOOD_FAITH_DECLARED, true)
            ->string(ConfessionColumn::STATUS, 32)
            ->optimisticLock()
            ->timestamps()
            ->index(ConfessionColumn::STATUS)
            ->index(ConfessionColumn::CONFESSION_REF)
            ->build();

        $schema->create(ConfessionTable::FAQS)
            ->id(ConfessionColumn::ID)
            ->string(ConfessionColumn::GROUP_KEY, 32)
            ->int(ConfessionColumn::POSITION, 0)
            ->boolean(ConfessionColumn::IS_ACTIVE, true)
            ->timestamps()
            ->softDeletes()
            ->index(ConfessionColumn::GROUP_KEY, ConfessionColumn::IS_ACTIVE, ConfessionColumn::POSITION)
            ->build();

        $schema->create(ConfessionTable::FAQ_TRANSLATIONS)
            ->id(ConfessionColumn::ID)
            ->foreignId(ConfessionColumn::FAQ_ID)
            ->string(ConfessionColumn::LOCALE, 16)
            ->string(ConfessionColumn::QUESTION, 255)
            ->longText(ConfessionColumn::ANSWER)
            ->unique(ConfessionColumn::FAQ_ID, ConfessionColumn::LOCALE)
            ->foreign(ConfessionColumn::FAQ_ID, ConfessionTable::FAQS)
            ->build();

        $schema->create(ConfessionTable::KVKK_MATRIX_ROWS)
            ->id(ConfessionColumn::ID)
            ->int(ConfessionColumn::POSITION, 0)
            ->boolean(ConfessionColumn::IS_ACTIVE, true)
            ->timestamps()
            ->build();

        $schema->create(ConfessionTable::KVKK_MATRIX_TRANSLATIONS)
            ->id(ConfessionColumn::ID)
            ->foreignId(ConfessionColumn::ROW_ID)
            ->string(ConfessionColumn::LOCALE, 16)
            ->string(ConfessionColumn::DATA_CATEGORY, 190)
            ->string(ConfessionColumn::PURPOSE, 255)
            ->string(ConfessionColumn::LEGAL_BASIS, 255)
            ->string(ConfessionColumn::RETENTION_PERIOD, 190)
            ->unique(ConfessionColumn::ROW_ID, ConfessionColumn::LOCALE)
            ->foreign(ConfessionColumn::ROW_ID, ConfessionTable::KVKK_MATRIX_ROWS)
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(ConfessionTable::KVKK_MATRIX_TRANSLATIONS);
        $schema->dropIfExists(ConfessionTable::KVKK_MATRIX_ROWS);
        $schema->dropIfExists(ConfessionTable::FAQ_TRANSLATIONS);
        $schema->dropIfExists(ConfessionTable::FAQS);
        $schema->dropIfExists(ConfessionTable::APPEALS);
        $schema->dropIfExists(ConfessionTable::REACTIONS);
        $schema->dropIfExists(ConfessionTable::COMMENTS);
        $schema->dropIfExists(ConfessionTable::CONFESSION_TAGS);
        $schema->dropIfExists(ConfessionTable::CONFESSIONS);
        $schema->dropIfExists(ConfessionTable::TAGS);
        $schema->dropIfExists(ConfessionTable::AUTHOR_ROLE_TRANSLATIONS);
        $schema->dropIfExists(ConfessionTable::AUTHOR_ROLES);
        $schema->dropIfExists(ConfessionTable::CATEGORY_TRANSLATIONS);
        $schema->dropIfExists(ConfessionTable::CATEGORIES);
        $schema->dropIfExists(ConfessionTable::SETTING_TRANSLATIONS);
        $schema->dropIfExists(ConfessionTable::SETTINGS);
    }
};
