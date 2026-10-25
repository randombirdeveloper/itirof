<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\MigrationColumn;
use App\Enums\TableName;

#[Table(TableName::MIGRATIONS)]
#[Fillable(MigrationColumn::MIGRATION, MigrationColumn::RAN_AT)]
#[Hidden]
final class MigrationRecord extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesTimestamps(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function migration(): string
    {
        $raw = $this->get(MigrationColumn::MIGRATION);

        return is_string($raw) ? $raw : '';
    }
}
