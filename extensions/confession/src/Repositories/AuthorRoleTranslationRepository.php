<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\AuthorRoleTranslation;

final class AuthorRoleTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return AuthorRoleTranslation::class;
    }

    public function save(AuthorRoleTranslation $translation): AuthorRoleTranslation
    {
        return $translation->save();
    }
}
