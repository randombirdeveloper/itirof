<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Example\Enums\ExampleColumn;
use Extensions\Example\Enums\ExampleTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(ExampleTable::ITEMS)
            ->id(ExampleColumn::ID)
            ->string(ExampleColumn::CODE, 64)
            ->unique(ExampleColumn::CODE)
            ->optimisticLock()
            ->timestamps()
            ->softDeletes()
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(ExampleTable::ITEMS);
    }
};
