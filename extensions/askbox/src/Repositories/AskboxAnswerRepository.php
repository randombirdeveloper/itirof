<?php

declare(strict_types=1);

namespace Extensions\Askbox\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Askbox\Entities\AskboxAnswer;
use Extensions\Askbox\Enums\AskboxColumn;

final class AskboxAnswerRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return AskboxAnswer::class;
    }

    public function findForQuestion(int $questionId, int $limit = 50): EntityCollection
    {
        return $this->query()
            ->where(AskboxColumn::QUESTION_ID, $questionId)
            ->orderBy(AskboxColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function save(AskboxAnswer $answer): AskboxAnswer
    {
        return $answer->save();
    }

    public function deleteByQuestionId(int $questionId): void
    {
        $this->query()->where(AskboxColumn::QUESTION_ID, $questionId)->delete();
    }
}
