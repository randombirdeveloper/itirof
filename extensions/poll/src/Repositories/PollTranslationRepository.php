<?php

declare(strict_types=1);

namespace Extensions\Poll\Repositories;

use App\Enums\Locale;
use App\Repositories\BaseRepository;
use Extensions\Poll\Entities\PollTranslation;
use Extensions\Poll\Enums\PollColumn;

final class PollTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return PollTranslation::class;
    }

    public function saveTranslation(int $pollId, Locale $locale, string $question, string $description = '', string $badgeLabel = ''): PollTranslation
    {
        $existing = $this->query()
            ->where(PollColumn::POLL_ID, $pollId)
            ->where(PollColumn::LOCALE, $locale->value)
            ->first();

        if ($existing instanceof PollTranslation) {
            $existing->fill([
                PollColumn::QUESTION->value => $question,
                PollColumn::DESCRIPTION->value => $description,
                PollColumn::BADGE_LABEL->value => $badgeLabel,
            ]);

            return $existing->save();
        }

        $tr = new PollTranslation([
            PollColumn::POLL_ID->value => $pollId,
            PollColumn::LOCALE->value => $locale->value,
            PollColumn::QUESTION->value => $question,
            PollColumn::DESCRIPTION->value => $description,
            PollColumn::BADGE_LABEL->value => $badgeLabel,
        ]);

        return $tr->save();
    }

    public function deleteByPollId(int $pollId): void
    {
        $this->query()->where(PollColumn::POLL_ID, $pollId)->delete();
    }
}
