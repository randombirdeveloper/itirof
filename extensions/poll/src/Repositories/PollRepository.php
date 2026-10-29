<?php

declare(strict_types=1);

namespace Extensions\Poll\Repositories;

use App\Entities\EntityCollection;
use App\Enums\Locale;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Poll\Entities\Poll;
use Extensions\Poll\Entities\PollTranslation;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollPlacement;
use Extensions\Poll\Enums\PollRelation;
use Extensions\Poll\Enums\PollStatus;

final class PollRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Poll::class;
    }

    public function findById(int $id): ?Poll
    {
        $entity = $this->query()
            ->with([PollRelation::TRANSLATIONS, PollRelation::OPTIONS])
            ->find($id);

        return $entity instanceof Poll ? $entity : null;
    }

    public function findBySlug(string $slug): ?Poll
    {
        $entity = $this->query()
            ->where(PollColumn::SLUG, $slug)
            ->with([PollRelation::TRANSLATIONS, PollRelation::OPTIONS])
            ->first();

        return $entity instanceof Poll ? $entity : null;
    }

    public function findByConfessionId(int $confessionId): ?Poll
    {
        if ($confessionId <= 0) {
            return null;
        }
        $entity = $this->query()
            ->where(PollColumn::CONFESSION_ID, $confessionId)
            ->with([PollRelation::TRANSLATIONS, PollRelation::OPTIONS])
            ->first();

        return $entity instanceof Poll ? $entity : null;
    }

    public function findByConfessionIds(array $confessionIds): array
    {
        $validIds = array_values(array_filter(
            array_map(static fn(mixed $id): int => is_numeric($id) ? (int) $id : 0, $confessionIds),
            static fn(int $id): bool => $id > 0,
        ));

        if ($validIds === []) {
            return [];
        }

        $polls = $this->query()
            ->whereIn(PollColumn::CONFESSION_ID, $validIds)
            ->where(PollColumn::STATUS, PollStatus::ACTIVE->value)
            ->with([PollRelation::TRANSLATIONS, PollRelation::OPTIONS])
            ->findAll();

        $map = [];
        foreach ($polls->all() as $poll) {
            if ($poll instanceof Poll && $poll->confessionId() !== null) {
                $map[$poll->confessionId()] = $poll;
            }
        }

        return $map;
    }

    public function findAllOrdered(): EntityCollection
    {
        return $this->query()
            ->orderBy(PollColumn::IS_PINNED, SortDirection::DESC)
            ->orderBy(PollColumn::SORT_ORDER, SortDirection::ASC)
            ->orderBy(PollColumn::ID, SortDirection::DESC)
            ->with([PollRelation::TRANSLATIONS, PollRelation::OPTIONS])
            ->findAll();
    }

    public function findActiveOrdered(): EntityCollection
    {
        return $this->query()
            ->where(PollColumn::STATUS, PollStatus::ACTIVE->value)
            ->orderBy(PollColumn::IS_PINNED, SortDirection::DESC)
            ->orderBy(PollColumn::SORT_ORDER, SortDirection::ASC)
            ->orderBy(PollColumn::ID, SortDirection::DESC)
            ->with([PollRelation::TRANSLATIONS, PollRelation::OPTIONS])
            ->findAll();
    }

    public function findActiveByPlacements(array $placements, int $limit = 10): EntityCollection
    {
        return $this->query()
            ->where(PollColumn::STATUS, PollStatus::ACTIVE->value)
            ->whereIn(PollColumn::PLACEMENT, $placements)
            ->orderBy(PollColumn::IS_PINNED, SortDirection::DESC)
            ->orderBy(PollColumn::SORT_ORDER, SortDirection::ASC)
            ->orderBy(PollColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->with([PollRelation::TRANSLATIONS, PollRelation::OPTIONS])
            ->findAll();
    }

    public function findLatestSidebarPoll(): ?Poll
    {
        $collection = $this->findActiveByPlacements([PollPlacement::SIDEBAR->value, PollPlacement::BOTH->value], 1);
        $first = $collection->first();

        return $first instanceof Poll ? $first : null;
    }

    public function resolveQuestion(Poll $poll, Locale $locale): string
    {
        $translations = $poll->relation(PollRelation::TRANSLATIONS);
        if (!$translations instanceof EntityCollection) {
            return $poll->slug();
        }
        $fallback = $poll->slug();
        foreach ($translations as $tr) {
            if ($tr instanceof PollTranslation) {
                if ($tr->locale() === $locale->value && $tr->question() !== '') {
                    return $tr->question();
                }
                if ($tr->locale() === Locale::EN->value && $tr->question() !== '') {
                    $fallback = $tr->question();
                }
            }
        }

        return $fallback;
    }

    public function resolveDescription(Poll $poll, Locale $locale): string
    {
        $translations = $poll->relation(PollRelation::TRANSLATIONS);
        if (!$translations instanceof EntityCollection) {
            return '';
        }
        $fallback = '';
        foreach ($translations as $tr) {
            if ($tr instanceof PollTranslation) {
                if ($tr->locale() === $locale->value && $tr->description() !== '') {
                    return $tr->description();
                }
                if ($tr->locale() === Locale::EN->value && $tr->description() !== '') {
                    $fallback = $tr->description();
                }
            }
        }

        return $fallback;
    }

    public function resolveBadgeLabel(Poll $poll, Locale $locale): string
    {
        $translations = $poll->relation(PollRelation::TRANSLATIONS);
        if (!$translations instanceof EntityCollection) {
            return '';
        }
        $fallback = '';
        foreach ($translations as $tr) {
            if ($tr instanceof PollTranslation) {
                if ($tr->locale() === $locale->value && $tr->badgeLabel() !== '') {
                    return $tr->badgeLabel();
                }
                if ($tr->locale() === Locale::EN->value && $tr->badgeLabel() !== '') {
                    $fallback = $tr->badgeLabel();
                }
            }
        }

        return $fallback;
    }

    public function incrementTotalVotes(int $id, int $delta = 1): void
    {
        if ($delta !== 0) {
            $this->query()->where(PollColumn::ID, $id)->increment(PollColumn::TOTAL_VOTES, $delta);
        }
    }

    public function save(Poll $poll): Poll
    {
        return $poll->save();
    }

    public function deleteById(int $id): void
    {
        $this->query()->where(PollColumn::ID, $id)->delete();
    }
}
