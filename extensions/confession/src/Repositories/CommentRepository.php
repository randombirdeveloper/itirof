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

    public function findRecentForAdmin(int $limit = 50, ?CommentStatus $status = null): EntityCollection
    {
        $query = $this->query()
            ->orderBy(ConfessionColumn::ID, SortDirection::DESC)
            ->with([ConfessionRelation::CONFESSION]);

        if ($status !== null) {
            $query->where(ConfessionColumn::STATUS, $status->value);
        }

        return $query->limit(max(1, $limit))->findAll();
    }

    public function countPublishedForConfession(int $confessionId): int
    {
        return $this->query()
            ->where(ConfessionColumn::CONFESSION_ID, $confessionId)
            ->where(ConfessionColumn::STATUS, CommentStatus::PUBLISHED->value)
            ->count();
    }

    public function incrementUpvoteCount(int $id, int $delta): int
    {
        if ($delta !== 0) {
            $this->query()->where(ConfessionColumn::ID, $id)->increment(ConfessionColumn::UPVOTE_COUNT, $delta);
        }
        $fresh = $this->findById($id);

        return $fresh instanceof Comment ? $fresh->upvoteCount() : 0;
    }

    public function save(Comment $comment): Comment
    {
        return $comment->save();
    }

    public function deleteById(int $id): bool
    {
        $entity = $this->findById($id);
        if ($entity === null) {
            return false;
        }

        return $entity->delete();
    }

    public function deleteByConfessionId(int $confessionId): int
    {
        return $this->query()
            ->where(ConfessionColumn::CONFESSION_ID, $confessionId)
            ->delete();
    }

    public function findLatestPendingByBody(string $body): ?Comment
    {
        $entity = $this->query()
            ->where(ConfessionColumn::STATUS, CommentStatus::PENDING->value)
            ->where(ConfessionColumn::BODY, $body)
            ->orderBy(ConfessionColumn::ID, SortDirection::DESC)
            ->first();

        return $entity instanceof Comment ? $entity : null;
    }
}
