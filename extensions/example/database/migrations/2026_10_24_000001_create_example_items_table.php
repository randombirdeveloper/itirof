<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Enums\PivotColumn;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create('example_items')
            ->id(PivotColumn::ID)
            ->string('code', 64)
            ->unique('code')
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists('example_items');
    }
};
