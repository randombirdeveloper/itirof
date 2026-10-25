<?php

declare(strict_types=1);

namespace Extensions\Poll\Repositories;

use App\Entities\EntityCollection;
use App\Enums\Locale;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Poll\Entities\PollOption;
use Extensions\Poll\Entities\PollOptionTranslation;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollRelation;

final class PollOptionRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return PollOption::class;
    }

    public function findById(int $id): ?PollOption
    {
        $entity = $this->query()
            ->with([PollRelation::TRANSLATIONS])
            ->find($id);

        return $entity instanceof PollOption ? $entity : null;
    }

    public function findByPollIdOrdered(int $pollId): EntityCollection
    {
        return $this->query()
            ->where(PollColumn::POLL_ID, $pollId)
            ->orderBy(PollColumn::SORT_ORDER, SortDirection::ASC)
            ->orderBy(PollColumn::ID, SortDirection::ASC)
            ->with([PollRelation::TRANSLATIONS])
            ->findAll();
    }

    public function resolveLabel(PollOption $option, Locale $locale): string
    {
        $translations = $option->relation(PollRelation::TRANSLATIONS);
        if (!$translations instanceof EntityCollection) {
            return '';
        }
        $fallback = '';
        foreach ($translations as $tr) {
            if ($tr instanceof PollOptionTranslation) {
                if ($tr->locale() === $locale->value && $tr->label() !== '') {
                    return $tr->label();
                }
                if ($tr->locale() === Locale::EN->value && $tr->label() !== '') {
                    $fallback = $tr->label();
                }
                if ($fallback === '' && $tr->label() !== '') {
                    $fallback = $tr->label();
                }
            }
        }

        return $fallback;
    }

    public function incrementVoteCount(int $id, int $delta = 1): void
    {
        if ($delta !== 0) {
            $this->query()->where(PollColumn::ID, $id)->increment(PollColumn::VOTE_COUNT, $delta);
        }
    }

    public function save(PollOption $option): PollOption
    {
        return $option->save();
    }

    public function deleteByPollId(int $pollId): void
    {
        $this->query()->where(PollColumn::POLL_ID, $pollId)->delete();
    }
}
