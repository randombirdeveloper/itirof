<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Gamification\Enums\GamificationColumn;
use Extensions\Gamification\Enums\GamificationTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        if (!$schema->hasTable(GamificationTable::BADGES)) {
            $schema->create(GamificationTable::BADGES, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(GamificationColumn::SLUG, 64);
                $table->string(GamificationColumn::TITLE, 120);
                $table->string(GamificationColumn::ICON_CLASS, 64);
                $table->int(GamificationColumn::MIN_KARMA, 0);
                $table->timestamps();
                $table->unique(GamificationColumn::SLUG);
            });
        }

        if (!$schema->hasTable(GamificationTable::PROFILES)) {
            $schema->create(GamificationTable::PROFILES, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(GamificationColumn::ALIAS_NAME, 80);
                $table->int(GamificationColumn::KARMA_POINTS, 0);
                $table->int(GamificationColumn::STREAK_DAYS, 1);
                $table->string(GamificationColumn::BADGE_SLUG, 64);
                $table->timestamps();
                $table->index(GamificationColumn::KARMA_POINTS);
            });
        }
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(GamificationTable::PROFILES);
        $schema->dropIfExists(GamificationTable::BADGES);
    }
};
