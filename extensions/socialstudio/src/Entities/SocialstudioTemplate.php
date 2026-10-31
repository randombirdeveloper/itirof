<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Socialstudio\Enums\SocialstudioColumn;
use Extensions\Socialstudio\Enums\SocialstudioTable;

#[Table(SocialstudioTable::TEMPLATES)]
#[Fillable(
    SocialstudioColumn::SLUG,
    SocialstudioColumn::TITLE,
    SocialstudioColumn::ASPECT_RATIO,
    SocialstudioColumn::GRADIENT_PRESET,
)]
#[Hidden]
final class SocialstudioTemplate extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function slug(): string
    {
        $val = $this->get(SocialstudioColumn::SLUG);

        return is_string($val) ? $val : '';
    }

    public function title(): string
    {
        $val = $this->get(SocialstudioColumn::TITLE);

        return is_string($val) ? $val : '';
    }

    public function aspectRatio(): string
    {
        $val = $this->get(SocialstudioColumn::ASPECT_RATIO);

        return is_string($val) ? $val : '9:16';
    }

    public function gradientPreset(): string
    {
        $val = $this->get(SocialstudioColumn::GRADIENT_PRESET);

        return is_string($val) ? $val : 'crimson';
    }
}
