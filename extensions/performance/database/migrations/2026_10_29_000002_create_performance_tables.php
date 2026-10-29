<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Performance\Enums\PerformanceColumn;
use Extensions\Performance\Enums\PerformanceTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        if (!$schema->hasTable(PerformanceTable::SETTINGS)) {
            $schema->create(PerformanceTable::SETTINGS, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(PerformanceColumn::SETTING_KEY, 64);
                $table->longText(PerformanceColumn::SETTING_VALUE, true);
                $table->timestamps();
                $table->unique(PerformanceColumn::SETTING_KEY);
            });
        }

        if (!$schema->hasTable(PerformanceTable::METRICS)) {
            $schema->create(PerformanceTable::METRICS, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(PerformanceColumn::METRIC_NAME, 32);
                $table->string(PerformanceColumn::METRIC_VALUE, 32);
                $table->string(PerformanceColumn::RATING, 32);
                $table->string(PerformanceColumn::PATH, 255);
                $table->string(PerformanceColumn::DEVICE, 32);
                $table->timestamps();
                $table->index(PerformanceColumn::METRIC_NAME);
            });
        }
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(PerformanceTable::METRICS);
        $schema->dropIfExists(PerformanceTable::SETTINGS);
    }
};
