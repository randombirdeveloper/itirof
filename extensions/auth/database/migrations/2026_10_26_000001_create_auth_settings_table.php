<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use Extensions\Auth\Enums\AuthColumn;
use Extensions\Auth\Enums\AuthTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(AuthTable::SETTINGS)
            ->id(AuthColumn::ID)
            ->string(AuthColumn::SETTING_KEY, 64)
            ->string(AuthColumn::SETTING_VALUE, 255)
            ->int(AuthColumn::VERSION, 1)
            ->timestamps()
            ->unique(AuthColumn::SETTING_KEY)
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(AuthTable::SETTINGS);
    }
};
