<?php

declare(strict_types=1);

namespace Extensions\Media\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Media\Enums\MediaColumn;
use Extensions\Media\Enums\MediaTable;

#[Table(MediaTable::ITEM_TRANSLATIONS)]
#[Fillable(
    MediaColumn::MEDIA_ITEM_ID,
    MediaColumn::LOCALE,
    MediaColumn::ALT_TEXT,
    MediaColumn::CAPTION,
)]
#[Hidden]
final class MediaItemTranslation extends BaseEntity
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

    public function locale(): string
    {
        $val = $this->get(MediaColumn::LOCALE);

        return is_string($val) ? $val : 'en';
    }

    public function altText(): string
    {
        $val = $this->get(MediaColumn::ALT_TEXT);

        return is_string($val) ? $val : '';
    }

    public function caption(): string
    {
        $val = $this->get(MediaColumn::CAPTION);

        return is_string($val) ? $val : '';
    }
}

