<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::FAQ_TRANSLATIONS)]
#[Fillable(
    ConfessionColumn::FAQ_ID,
    ConfessionColumn::LOCALE,
    ConfessionColumn::QUESTION,
    ConfessionColumn::ANSWER,
)]
#[Hidden]
final class FaqTranslation extends BaseEntity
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

    public function faqId(): int
    {
        $raw = $this->get(ConfessionColumn::FAQ_ID);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function locale(): string
    {
        $raw = $this->get(ConfessionColumn::LOCALE);

        return is_string($raw) ? $raw : 'en';
    }

    public function question(): string
    {
        $raw = $this->get(ConfessionColumn::QUESTION);

        return is_string($raw) ? $raw : '';
    }

    public function answer(): string
    {
        $raw = $this->get(ConfessionColumn::ANSWER);

        return is_string($raw) ? $raw : '';
    }
}
