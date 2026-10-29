<?php

declare(strict_types=1);

namespace Extensions\Media\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Media\Enums\MediaColumn;
use Extensions\Media\Enums\MediaTable;

#[Table(MediaTable::VARIANTS)]
#[Fillable(
    MediaColumn::MEDIA_ITEM_ID,
    MediaColumn::VARIANT_KEY,
    MediaColumn::FILENAME,
    MediaColumn::MIME_TYPE,
    MediaColumn::WIDTH,
    MediaColumn::HEIGHT,
    MediaColumn::SIZE_BYTES,
)]
#[Hidden]
final class MediaVariant extends BaseEntity
{
    public static function usesTimestamps(): bool
    {
        return false;
    }

    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function mediaItemId(): int
    {
        $val = $this->get(MediaColumn::MEDIA_ITEM_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function variantKey(): string
    {
        $val = $this->get(MediaColumn::VARIANT_KEY);

        return is_string($val) ? $val : '';
    }

    public function filename(): string
    {
        $val = $this->get(MediaColumn::FILENAME);

        return is_string($val) ? $val : '';
    }
}

