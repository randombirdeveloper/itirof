<?php

declare(strict_types=1);

namespace Extensions\Report\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Report\Entities\ReportCategoryTranslation;
use Extensions\Report\Enums\ReportColumn;

final class ReportCategoryTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return ReportCategoryTranslation::class;
    }

    public function upsert(int $categoryId, string $locale, string $name, string $description): ReportCategoryTranslation
    {
        $existing = $this->query()
            ->where(ReportColumn::CATEGORY_ID, $categoryId)
            ->where(ReportColumn::LOCALE, $locale)
            ->first();

        if ($existing instanceof ReportCategoryTranslation) {
            $existing->fill([
                ReportColumn::NAME->value => substr($name, 0, 120),
                ReportColumn::DESCRIPTION->value => substr($description, 0, 255),
            ]);

            return $existing->save();
        }

        $trans = new ReportCategoryTranslation([
            ReportColumn::CATEGORY_ID->value => $categoryId,
            ReportColumn::LOCALE->value => $locale,
            ReportColumn::NAME->value => substr($name, 0, 120),
            ReportColumn::DESCRIPTION->value => substr($description, 0, 255),
            ReportColumn::VERSION->value => 1,
        ]);

        return $trans->save();
    }

    public function deleteByCategoryId(int $categoryId): void
    {
        $this->query()->where(ReportColumn::CATEGORY_ID, $categoryId)->delete();
    }
}
