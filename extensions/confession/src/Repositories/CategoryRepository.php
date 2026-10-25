<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Entities\EntityCollection;
use App\Enums\Locale;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\Category;
use Extensions\Confession\Entities\CategoryTranslation;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionRelation;

final class CategoryRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Category::class;
    }

    public function findById(int $id): ?Category
    {
        $entity = $this->query()->with([ConfessionRelation::TRANSLATIONS])->find($id);

        return $entity instanceof Category ? $entity : null;
    }

    public function findBySlug(string $slug): ?Category
    {
        $entity = $this->query()
            ->where(ConfessionColumn::SLUG, $slug)
            ->with([ConfessionRelation::TRANSLATIONS])
            ->first();

        return $entity instanceof Category ? $entity : null;
    }

    public function findActiveOrderedWithTranslations(): EntityCollection
    {
        return $this->query()
            ->where(ConfessionColumn::IS_ACTIVE, 1)
            ->orderBy(ConfessionColumn::POSITION, SortDirection::ASC)
            ->with([ConfessionRelation::TRANSLATIONS])
            ->findAll();
    }

    public function resolveName(Category $category, Locale $locale): string
    {
        $translations = $category->relation(ConfessionRelation::TRANSLATIONS);
        if (!$translations instanceof EntityCollection) {
            return $category->slug();
        }

        $fallback = $category->slug();
        foreach ($translations as $tr) {
            if (!$tr instanceof CategoryTranslation) {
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

    public function resolveDescription(Category $category, Locale $locale): string
    {
        $translations = $category->relation(ConfessionRelation::TRANSLATIONS);
        if (!$translations instanceof EntityCollection) {
            return $this->resolveName($category, $locale);
        }

        $fallback = $this->resolveName($category, $locale);
        foreach ($translations as $tr) {
            if (!$tr instanceof CategoryTranslation) {
                continue;
            }
            if ($tr->locale() === $locale->value && $tr->description() !== '') {
                return $tr->description();
            }
            if ($tr->locale() === Locale::EN->value && $tr->description() !== '') {
                $fallback = $tr->description();
            }
        }

        return $fallback;
    }

    public function save(Category $category): Category
    {
        return $category->save();
    }
}
