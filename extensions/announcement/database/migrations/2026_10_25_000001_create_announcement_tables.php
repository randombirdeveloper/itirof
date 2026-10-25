<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Announcement\Enums\AnnouncementColumn;
use Extensions\Announcement\Enums\AnnouncementTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(AnnouncementTable::ANNOUNCEMENTS)
            ->id(AnnouncementColumn::ID)
            ->string(AnnouncementColumn::SLUG, 128)
            ->string(AnnouncementColumn::VARIANT, 32)
            ->string(AnnouncementColumn::PLACEMENT, 32)
            ->string(AnnouncementColumn::PAGE_SCOPE, 32)
            ->string(AnnouncementColumn::ICON_CLASS, 64)
            ->boolean(AnnouncementColumn::IS_PINNED, false)
            ->boolean(AnnouncementColumn::IS_DISMISSIBLE, true)
            ->string(AnnouncementColumn::STATUS, 32)
            ->int(AnnouncementColumn::SORT_ORDER, 0)
            ->int(AnnouncementColumn::VERSION, 1)
            ->timestamps()
            ->unique(AnnouncementColumn::SLUG)
            ->build();

        $schema->create(AnnouncementTable::ANNOUNCEMENT_TRANSLATIONS)
            ->id(AnnouncementColumn::ID)
            ->int(AnnouncementColumn::ANNOUNCEMENT_ID)
            ->string(AnnouncementColumn::LOCALE, 16)
            ->string(AnnouncementColumn::BADGE_LABEL, 64)
            ->string(AnnouncementColumn::TITLE, 220)
            ->string(AnnouncementColumn::BODY, 600)
            ->nullableString(AnnouncementColumn::CTA_LABEL, 80)
            ->nullableString(AnnouncementColumn::CTA_URL, 255)
            ->timestamps()
            ->unique(AnnouncementColumn::ANNOUNCEMENT_ID, AnnouncementColumn::LOCALE)
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(AnnouncementTable::ANNOUNCEMENT_TRANSLATIONS);
        $schema->dropIfExists(AnnouncementTable::ANNOUNCEMENTS);
    }
};
