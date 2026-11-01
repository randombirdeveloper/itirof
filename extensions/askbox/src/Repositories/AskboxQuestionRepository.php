<?php

declare(strict_types=1);

namespace Extensions\Askbox\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Askbox\Entities\AskboxQuestion;
use Extensions\Askbox\Enums\AskboxColumn;

final class AskboxQuestionRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return AskboxQuestion::class;
    }

    public function findById(int $id): ?AskboxQuestion
    {
        $found = $this->query()->find($id);

        return $found instanceof AskboxQuestion ? $found : null;
    }

    public function findActiveLatest(): ?AskboxQuestion
    {
        $found = $this->query()
            ->where(AskboxColumn::IS_ACTIVE, 1)
            ->orderBy(AskboxColumn::ID, SortDirection::DESC)
            ->first();

        return $found instanceof AskboxQuestion ? $found : null;
    }

    public function findAllOrdered(int $limit = 30): EntityCollection
    {
        return $this->query()
            ->orderBy(AskboxColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function save(AskboxQuestion $question): AskboxQuestion
    {
        return $question->save();
    }

    public function incrementAnswerCount(int $questionId): void
    {
        $this->query()->where(AskboxColumn::ID, $questionId)->increment(AskboxColumn::ANSWER_COUNT, 1);
    }

    public function deleteQuestion(AskboxQuestion $question): void
    {
        $question->forceDelete();
    }
}
