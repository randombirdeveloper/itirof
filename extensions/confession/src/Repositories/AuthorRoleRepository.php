<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Entities\EntityCollection;
use App\Enums\Locale;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\AuthorRole;
use Extensions\Confession\Entities\AuthorRoleTranslation;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionRelation;

final class AuthorRoleRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return AuthorRole::class;
    }

    public function findById(int $id): ?AuthorRole
    {
        $entity = $this->query()->with([ConfessionRelation::TRANSLATIONS])->find($id);

        return $entity instanceof AuthorRole ? $entity : null;
    }

    public function findBySlug(string $slug): ?AuthorRole
    {
        $entity = $this->query()
            ->where(ConfessionColumn::SLUG, $slug)
            ->with([ConfessionRelation::TRANSLATIONS])
            ->first();

        return $entity instanceof AuthorRole ? $entity : null;
    }

    public function findAllOrderedWithTranslations(): EntityCollection
    {
        return $this->query()
            ->orderBy(ConfessionColumn::POSITION, SortDirection::ASC)
            ->with([ConfessionRelation::TRANSLATIONS])
            ->findAll();
    }

    public function resolveName(AuthorRole $role, Locale $locale): string
    {
        $translations = $role->relation(ConfessionRelation::TRANSLATIONS);
        if (!$translations instanceof EntityCollection) {
            return $role->slug();
        }

        $fallback = $role->slug();
        foreach ($translations as $tr) {
            if (!$tr instanceof AuthorRoleTranslation) {
                continue;
            }
            if ($tr->locale() === $locale->value && $tr->name() !== '') {
                return $tr->name();
            }
            if ($tr->locale() === Locale::EN->value && $tr->name() !== '') {
                $fallback = $tr->name();
            }
        }

        return $fallback;
    }

    public function save(AuthorRole $role): AuthorRole
    {
        return $role->save();
    }
}
