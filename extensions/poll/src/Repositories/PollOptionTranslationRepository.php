<?php

declare(strict_types=1);

namespace Extensions\Poll\Repositories;

use App\Enums\Locale;
use App\Repositories\BaseRepository;
use Extensions\Poll\Entities\PollOptionTranslation;
use Extensions\Poll\Enums\PollColumn;

final class PollOptionTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return PollOptionTranslation::class;
    }

    public function saveTranslation(int $optionId, Locale $locale, string $label): PollOptionTranslation
    {
        $existing = $this->query()
            ->where(PollColumn::OPTION_ID, $optionId)
            ->where(PollColumn::LOCALE, $locale->value)
            ->first();

        if ($existing instanceof PollOptionTranslation) {
            $existing->fill([PollColumn::LABEL->value => $label]);

            return $existing->save();
        }

        $tr = new PollOptionTranslation([
            PollColumn::OPTION_ID->value => $optionId,
            PollColumn::LOCALE->value => $locale->value,
            PollColumn::LABEL->value => $label,
        ]);

        return $tr->save();
    }

    public function deleteByOptionIds(array $optionIds): void
    {
        if ($optionIds === []) {
            return;
        }
        $this->query()->whereIn(PollColumn::OPTION_ID, $optionIds)->delete();
    }
}
