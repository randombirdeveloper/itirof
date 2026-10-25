<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\SettingTranslation;

final class SettingTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return SettingTranslation::class;
    }

    public function save(SettingTranslation $translation): SettingTranslation
    {
        return $translation->save();
    }
}
