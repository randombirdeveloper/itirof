<?php

declare(strict_types=1);

namespace Extensions\Backup\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Backup\Enums\BackupColumn;
use Extensions\Backup\Enums\BackupTable;

#[Table(BackupTable::ARCHIVES)]
#[Fillable(
    BackupColumn::FILENAME,
    BackupColumn::LABEL,
    BackupColumn::SIZE_BYTES,
    BackupColumn::CHECKSUM_SHA256,
    BackupColumn::RECORD_COUNT,
    BackupColumn::CREATED_BY,
)]
#[Hidden]
final class BackupArchive extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function filename(): string
    {
        $val = $this->get(BackupColumn::FILENAME);

        return is_string($val) ? $val : '';
    }

    public function labelText(): string
    {
        $val = $this->get(BackupColumn::LABEL);

        return is_string($val) ? $val : '';
    }

    public function sizeBytes(): int
    {
        $val = $this->get(BackupColumn::SIZE_BYTES);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function checksumSha256(): string
    {
        $val = $this->get(BackupColumn::CHECKSUM_SHA256);

        return is_string($val) ? $val : '';
    }

    public function recordCount(): int
    {
        $val = $this->get(BackupColumn::RECORD_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function createdBy(): ?int
    {
        $val = $this->get(BackupColumn::CREATED_BY);

        return is_numeric($val) ? (int) $val : null;
    }

    public function createdAt(): string
    {
        $val = $this->get(BackupColumn::CREATED_AT);

        return is_string($val) ? $val : '';
    }
}
