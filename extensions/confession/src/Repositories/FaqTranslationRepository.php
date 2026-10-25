<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\FaqTranslation;

final class FaqTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return FaqTranslation::class;
    }

    public function save(FaqTranslation $translation): FaqTranslation
    {
        return $translation->save();
    }
}
