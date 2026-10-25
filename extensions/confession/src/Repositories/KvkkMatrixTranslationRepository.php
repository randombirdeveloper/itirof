<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\KvkkMatrixTranslation;

final class KvkkMatrixTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return KvkkMatrixTranslation::class;
    }

    public function save(KvkkMatrixTranslation $translation): KvkkMatrixTranslation
    {
        return $translation->save();
    }
}
