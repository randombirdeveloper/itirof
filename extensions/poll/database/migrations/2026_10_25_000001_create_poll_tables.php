<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(PollTable::POLLS)
            ->id(PollColumn::ID)
            ->string(PollColumn::SLUG, 128)
            ->nullableInt(PollColumn::CONFESSION_ID)
            ->string(PollColumn::PLACEMENT, 32)
            ->string(PollColumn::PAGE_SCOPE, 32)
            ->string(PollColumn::STATUS, 32)
            ->boolean(PollColumn::ALLOW_MULTIPLE, false)
            ->boolean(PollColumn::IS_PINNED, false)
            ->int(PollColumn::TOTAL_VOTES, 0)
            ->int(PollColumn::SORT_ORDER, 0)
            ->int(PollColumn::VERSION, 1)
            ->timestamps()
            ->unique(PollColumn::SLUG)
            ->build();

        $schema->create(PollTable::POLL_TRANSLATIONS)
            ->id(PollColumn::ID)
            ->int(PollColumn::POLL_ID)
            ->string(PollColumn::LOCALE, 16)
            ->string(PollColumn::QUESTION, 255)
            ->nullableString(PollColumn::DESCRIPTION, 500)
            ->nullableString(PollColumn::BADGE_LABEL, 64)
            ->timestamps()
            ->unique(PollColumn::POLL_ID, PollColumn::LOCALE)
            ->build();

        $schema->create(PollTable::POLL_OPTIONS)
            ->id(PollColumn::ID)
            ->int(PollColumn::POLL_ID)
            ->int(PollColumn::VOTE_COUNT, 0)
            ->int(PollColumn::SORT_ORDER, 0)
            ->int(PollColumn::VERSION, 1)
            ->timestamps()
            ->build();

        $schema->create(PollTable::POLL_OPTION_TRANSLATIONS)
            ->id(PollColumn::ID)
            ->int(PollColumn::OPTION_ID)
            ->string(PollColumn::LOCALE, 16)
            ->string(PollColumn::LABEL, 190)
            ->timestamps()
            ->unique(PollColumn::OPTION_ID, PollColumn::LOCALE)
            ->build();

        $schema->create(PollTable::POLL_VOTES)
            ->id(PollColumn::ID)
            ->int(PollColumn::POLL_ID)
            ->int(PollColumn::OPTION_ID)
            ->string(PollColumn::VOTER_FINGERPRINT, 64)
            ->unique(PollColumn::POLL_ID, PollColumn::OPTION_ID, PollColumn::VOTER_FINGERPRINT)
            ->timestamps()
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(PollTable::POLL_VOTES);
        $schema->dropIfExists(PollTable::POLL_OPTION_TRANSLATIONS);
        $schema->dropIfExists(PollTable::POLL_OPTIONS);
        $schema->dropIfExists(PollTable::POLL_TRANSLATIONS);
        $schema->dropIfExists(PollTable::POLLS);
    }
};
