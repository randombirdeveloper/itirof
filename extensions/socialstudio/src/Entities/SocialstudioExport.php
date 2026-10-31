<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Socialstudio\Enums\SocialstudioColumn;
use Extensions\Socialstudio\Enums\SocialstudioTable;

#[Table(SocialstudioTable::EXPORTS)]
#[Fillable(
    SocialstudioColumn::TARGET_ID,
    SocialstudioColumn::ASPECT_RATIO,
    SocialstudioColumn::QUOTE_TEXT,
    SocialstudioColumn::EXPORT_COUNT,
)]
#[Hidden]
final class SocialstudioExport extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function targetId(): int
    {
        $val = $this->get(SocialstudioColumn::TARGET_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function aspectRatio(): string
    {
        $val = $this->get(SocialstudioColumn::ASPECT_RATIO);

        return is_string($val) ? $val : '9:16';
    }

    public function quoteText(): string
    {
        $val = $this->get(SocialstudioColumn::QUOTE_TEXT);

        return is_string($val) ? $val : '';
    }

    public function exportCount(): int
    {
        $val = $this->get(SocialstudioColumn::EXPORT_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }
}
