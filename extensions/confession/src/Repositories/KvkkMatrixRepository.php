<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Entities\EntityCollection;
use App\Enums\Locale;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\KvkkMatrixRow;
use Extensions\Confession\Entities\KvkkMatrixTranslation;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionRelation;

final class KvkkMatrixRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return KvkkMatrixRow::class;
    }

    public function findActiveOrderedWithTranslations(): EntityCollection
    {
        return $this->query()
            ->where(ConfessionColumn::IS_ACTIVE, 1)
            ->orderBy(ConfessionColumn::POSITION, SortDirection::ASC)
            ->with([ConfessionRelation::TRANSLATIONS])
            ->findAll();
    }

    public function resolveRowFields(KvkkMatrixRow $row, Locale $locale): array
    {
        $translations = $row->relation(ConfessionRelation::TRANSLATIONS);
        if (!$translations instanceof EntityCollection) {
            return ['data_category' => '', 'purpose' => '', 'legal_basis' => '', 'retention_period' => ''];
        }

        $fallback = ['data_category' => '', 'purpose' => '', 'legal_basis' => '', 'retention_period' => ''];
        foreach ($translations as $tr) {
            if (!$tr instanceof KvkkMatrixTranslation) {
                continue;
            }
            $current = [
                'data_category' => $tr->dataCategory(),
                'purpose' => $tr->purpose(),
                'legal_basis' => $tr->legalBasis(),
                'retention_period' => $tr->retentionPeriod(),
            ];
            if ($tr->locale() === $locale->value && $tr->dataCategory() !== '') {
                return $current;
            }
            if ($tr->locale() === Locale::EN->value || $fallback['data_category'] === '') {
                $fallback = $current;
            }
        }

        return $fallback;
    }

    public function save(KvkkMatrixRow $row): KvkkMatrixRow
    {
        return $row->save();
    }
}
