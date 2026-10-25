<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\CategoryTranslation;

final class CategoryTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return CategoryTranslation::class;
    }

    public function save(CategoryTranslation $translation): CategoryTranslation
    {
        return $translation->save();
    }
}
