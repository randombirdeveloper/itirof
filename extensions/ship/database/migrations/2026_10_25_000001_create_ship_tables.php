<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Ship\Enums\ShipColumn;
use Extensions\Ship\Enums\ShipTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(ShipTable::NAMES)
            ->id(ShipColumn::ID)
            ->string(ShipColumn::GENDER, 16)
            ->string(ShipColumn::NAME, 48)
            ->string(ShipColumn::NORMALIZED_NAME, 48)
            ->int(ShipColumn::POPULARITY_RANK, 1)
            ->boolean(ShipColumn::IS_ACTIVE, true)
            ->int(ShipColumn::VERSION, 1)
            ->timestamps()
            ->unique(ShipColumn::GENDER, ShipColumn::NORMALIZED_NAME)
            ->index(ShipColumn::GENDER, ShipColumn::IS_ACTIVE, ShipColumn::POPULARITY_RANK)
            ->build();

        $schema->create(ShipTable::SHIPS)
            ->id(ShipColumn::ID)
            ->int(ShipColumn::MALE_NAME_ID)
            ->int(ShipColumn::FEMALE_NAME_ID)
            ->string(ShipColumn::MALE_NAME_TEXT, 48)
            ->string(ShipColumn::FEMALE_NAME_TEXT, 48)
            ->string(ShipColumn::SHIP_NICKNAME, 64)
            ->nullableString(ShipColumn::NOTE, 160)
            ->int(ShipColumn::COMPATIBILITY_SCORE, 80)
            ->int(ShipColumn::VOTE_COUNT, 1)
            ->string(ShipColumn::STATUS, 24)
            ->int(ShipColumn::VERSION, 1)
            ->timestamps()
            ->unique(ShipColumn::MALE_NAME_ID, ShipColumn::FEMALE_NAME_ID)
            ->index(ShipColumn::STATUS, ShipColumn::VOTE_COUNT)
            ->build();

        $schema->create(ShipTable::VOTES)
            ->id(ShipColumn::ID)
            ->int(ShipColumn::SHIP_ID)
            ->string(ShipColumn::VOTER_HASH, 64)
            ->int(ShipColumn::VERSION, 1)
            ->timestamps()
            ->unique(ShipColumn::SHIP_ID, ShipColumn::VOTER_HASH)
            ->build();

        $schema->create(ShipTable::SETTINGS)
            ->id(ShipColumn::ID)
            ->string(ShipColumn::SETTING_KEY, 64)
            ->string(ShipColumn::SETTING_VALUE, 255)
            ->int(ShipColumn::VERSION, 1)
            ->timestamps()
            ->unique(ShipColumn::SETTING_KEY)
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(ShipTable::SETTINGS);
        $schema->dropIfExists(ShipTable::VOTES);
        $schema->dropIfExists(ShipTable::SHIPS);
        $schema->dropIfExists(ShipTable::NAMES);
    }
};
