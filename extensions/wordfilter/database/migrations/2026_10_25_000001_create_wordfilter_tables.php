<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Wordfilter\Enums\WordfilterColumn;
use Extensions\Wordfilter\Enums\WordfilterTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(WordfilterTable::TERMS)
            ->id(WordfilterColumn::ID)
            ->string(WordfilterColumn::TERM, 120)
            ->string(WordfilterColumn::NORMALIZED_TERM, 120)
            ->string(WordfilterColumn::MATCH_MODE, 16)
            ->boolean(WordfilterColumn::IS_ACTIVE, true)
            ->int(WordfilterColumn::HIT_COUNT, 0)
            ->int(WordfilterColumn::VERSION, 1)
            ->timestamps()
            ->unique(WordfilterColumn::NORMALIZED_TERM, WordfilterColumn::MATCH_MODE)
            ->build();

        $schema->create(WordfilterTable::SETTINGS)
            ->id(WordfilterColumn::ID)
            ->string(WordfilterColumn::SETTING_KEY, 64)
            ->string(WordfilterColumn::SETTING_VALUE, 255)
            ->int(WordfilterColumn::VERSION, 1)
            ->timestamps()
            ->unique(WordfilterColumn::SETTING_KEY)
            ->build();

        $schema->create(WordfilterTable::HITS)
            ->id(WordfilterColumn::ID)
            ->int(WordfilterColumn::TERM_ID, 0)
            ->string(WordfilterColumn::CONTEXT_TYPE, 64)
            ->string(WordfilterColumn::FIELD_NAME, 64)
            ->string(WordfilterColumn::CONTENT_HASH, 64)
            ->int(WordfilterColumn::VERSION, 1)
            ->timestamps()
            ->index(WordfilterColumn::TERM_ID)
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(WordfilterTable::HITS);
        $schema->dropIfExists(WordfilterTable::SETTINGS);
        $schema->dropIfExists(WordfilterTable::TERMS);
    }
};
