<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use App\Enums\PivotColumn;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create('example_items', static function (TableBlueprint $table): void {
            $table->id(PivotColumn::ID);
            $table->string('code', 64)->unique('code');
            $table->optimisticLock();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists('example_items');
    }
};
