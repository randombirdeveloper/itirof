<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Versus\Enums\VersusColumn;
use Extensions\Versus\Enums\VersusTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        if (!$schema->hasTable(VersusTable::DUELS)) {
            $schema->create(VersusTable::DUELS, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(VersusColumn::TITLE, 160);
                $table->string(VersusColumn::OPTION_A, 120);
                $table->string(VersusColumn::OPTION_B, 120);
                $table->int(VersusColumn::VOTES_A, 0);
                $table->int(VersusColumn::VOTES_B, 0);
                $table->boolean(VersusColumn::IS_ACTIVE, true);
                $table->timestamps();
            });
        }

        if (!$schema->hasTable(VersusTable::VOTES)) {
            $schema->create(VersusTable::VOTES, static function (TableBlueprint $table): void {
                $table->id();
                $table->foreignId(VersusColumn::DUEL_ID);
                $table->string(VersusColumn::VOTER_KEY, 80);
                $table->string(VersusColumn::SIDE, 8);
                $table->timestamps();
                $table->index(VersusColumn::DUEL_ID);
            });
        }
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(VersusTable::VOTES);
        $schema->dropIfExists(VersusTable::DUELS);
    }
};
