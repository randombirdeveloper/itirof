<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Database\SchemaBuilder;

interface MigrationInterface
{
    public function up(SchemaBuilder $schema): void;

    public function down(SchemaBuilder $schema): void;
}
