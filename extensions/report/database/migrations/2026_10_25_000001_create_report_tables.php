<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Report\Enums\ReportColumn;
use Extensions\Report\Enums\ReportTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(ReportTable::CATEGORIES)
            ->id(ReportColumn::ID)
            ->string(ReportColumn::SLUG, 64)
            ->int(ReportColumn::SEVERITY, 2)
            ->boolean(ReportColumn::IS_ACTIVE, true)
            ->int(ReportColumn::SORT_ORDER, 0)
            ->int(ReportColumn::VERSION, 1)
            ->timestamps()
            ->unique(ReportColumn::SLUG)
            ->build();

        $schema->create(ReportTable::CATEGORY_TRANSLATIONS)
            ->id(ReportColumn::ID)
            ->int(ReportColumn::CATEGORY_ID)
            ->string(ReportColumn::LOCALE, 16)
            ->string(ReportColumn::NAME, 120)
            ->string(ReportColumn::DESCRIPTION, 255)
            ->int(ReportColumn::VERSION, 1)
            ->timestamps()
            ->unique(ReportColumn::CATEGORY_ID, ReportColumn::LOCALE)
            ->build();

        $schema->create(ReportTable::CASES)
            ->id(ReportColumn::ID)
            ->string(ReportColumn::TARGET_TYPE, 32)
            ->int(ReportColumn::TARGET_ID)
            ->int(ReportColumn::TOP_CATEGORY_ID, 0)
            ->int(ReportColumn::REPORT_COUNT, 0)
            ->int(ReportColumn::MAX_SEVERITY, 1)
            ->string(ReportColumn::STATUS, 24)
            ->string(ReportColumn::TARGET_TITLE, 220)
            ->text(ReportColumn::TARGET_EXCERPT)
            ->string(ReportColumn::TARGET_URL, 255)
            ->nullableString(ReportColumn::RESOLUTION_NOTE, 255)
            ->nullableInt(ReportColumn::RESOLVED_BY)
            ->int(ReportColumn::VERSION, 1)
            ->timestamps()
            ->unique(ReportColumn::TARGET_TYPE, ReportColumn::TARGET_ID)
            ->index(ReportColumn::STATUS, ReportColumn::MAX_SEVERITY)
            ->build();

        $schema->create(ReportTable::REPORTS)
            ->id(ReportColumn::ID)
            ->int(ReportColumn::CASE_ID)
            ->int(ReportColumn::CATEGORY_ID)
            ->string(ReportColumn::REPORTER_HASH, 64)
            ->string(ReportColumn::DETAILS, 600)
            ->int(ReportColumn::VERSION, 1)
            ->timestamps()
            ->unique(ReportColumn::CASE_ID, ReportColumn::REPORTER_HASH)
            ->build();

        $schema->create(ReportTable::SETTINGS)
            ->id(ReportColumn::ID)
            ->string(ReportColumn::SETTING_KEY, 64)
            ->string(ReportColumn::SETTING_VALUE, 255)
            ->int(ReportColumn::VERSION, 1)
            ->timestamps()
            ->unique(ReportColumn::SETTING_KEY)
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(ReportTable::SETTINGS);
        $schema->dropIfExists(ReportTable::REPORTS);
        $schema->dropIfExists(ReportTable::CASES);
        $schema->dropIfExists(ReportTable::CATEGORY_TRANSLATIONS);
        $schema->dropIfExists(ReportTable::CATEGORIES);
    }
};
