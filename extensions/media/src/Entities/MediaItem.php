<?php

declare(strict_types=1);

namespace Extensions\Media\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Media\Enums\MediaColumn;
use Extensions\Media\Enums\MediaTable;

#[Table(MediaTable::ITEMS)]
#[Fillable(
    MediaColumn::UUID,
    MediaColumn::FILENAME,
    MediaColumn::ORIGINAL_NAME,
    MediaColumn::MIME_TYPE,
    MediaColumn::SIZE_BYTES,
    MediaColumn::WIDTH,
    MediaColumn::HEIGHT,
    MediaColumn::SHA256_HASH,
    MediaColumn::UPLOADED_BY,
)]
#[Hidden]
final class MediaItem extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function uuid(): string
    {
        $val = $this->get(MediaColumn::UUID);

        return is_string($val) ? $val : '';
    }

    public function filename(): string
    {
        $val = $this->get(MediaColumn::FILENAME);

        return is_string($val) ? $val : '';
    }

    public function originalName(): string
    {
        $val = $this->get(MediaColumn::ORIGINAL_NAME);

        return is_string($val) ? $val : '';
    }

    public function mimeType(): string
    {
        $val = $this->get(MediaColumn::MIME_TYPE);

        return is_string($val) ? $val : '';
    }

    public function sizeBytes(): int
    {
        $val = $this->get(MediaColumn::SIZE_BYTES);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function width(): ?int
    {
        $val = $this->get(MediaColumn::WIDTH);

        return is_numeric($val) ? (int) $val : null;
    }

    public function height(): ?int
    {
        $val = $this->get(MediaColumn::HEIGHT);

        return is_numeric($val) ? (int) $val : null;
    }

    public function sha256Hash(): string
    {
        $val = $this->get(MediaColumn::SHA256_HASH);

        return is_string($val) ? $val : '';
    }
}

