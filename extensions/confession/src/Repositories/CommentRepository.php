<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\Comment;
use Extensions\Confession\Enums\CommentStatus;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionRelation;

final class CommentRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Comment::class;
    }

    public function findById(int $id): ?Comment
    {
        $entity = $this->query()->find($id);

        return $entity instanceof Comment ? $entity : null;
    }

    public function findPublishedForConfession(int $confessionId): EntityCollection
    {
        return $this->query()
            ->where(ConfessionColumn::CONFESSION_ID, $confessionId)
            ->where(ConfessionColumn::STATUS, CommentStatus::PUBLISHED->value)
            ->orderBy(ConfessionColumn::ID, SortDirection::ASC)
            ->findAll();
    }

    public function findRecentPublishedWithConfession(int $limit = 4): EntityCollection
    {
        return $this->query()
            ->where(ConfessionColumn::STATUS, CommentStatus::PUBLISHED->value)
            ->orderBy(ConfessionColumn::ID, SortDirection::DESC)
            ->with([ConfessionRelation::CONFESSION])
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function save(Comment $comment): Comment
    {
        return $comment->save();
    }
}
