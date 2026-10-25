<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use Extensions\Confession\Enums\CommentStatus;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::COMMENTS)]
#[Fillable(
    ConfessionColumn::CONFESSION_ID,
    ConfessionColumn::PARENT_ID,
    ConfessionColumn::AUTHOR_ALIAS,
    ConfessionColumn::AUTHOR_BADGE,
    ConfessionColumn::IS_OP_REPLY,
    ConfessionColumn::BODY,
    ConfessionColumn::UPVOTE_COUNT,
    ConfessionColumn::STATUS,
    ConfessionColumn::VERSION,
)]
#[Hidden(ConfessionColumn::DELETED_AT)]
final class Comment extends BaseEntity
{
    public function confessionId(): int
    {
        $raw = $this->get(ConfessionColumn::CONFESSION_ID);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function parentId(): ?int
    {
        $raw = $this->get(ConfessionColumn::PARENT_ID);
        if (is_int($raw)) {
            return $raw > 0 ? $raw : null;
        }
        if (is_numeric($raw)) {
            $int = (int) $raw;

            return $int > 0 ? $int : null;
        }

        return null;
    }

    public function authorAlias(): string
    {
        $raw = $this->get(ConfessionColumn::AUTHOR_ALIAS);

        return is_string($raw) ? $raw : '';
    }

    public function authorBadge(): ?string
    {
        $raw = $this->get(ConfessionColumn::AUTHOR_BADGE);

        return is_string($raw) && $raw !== '' ? $raw : null;
    }

    public function isOpReply(): bool
    {
        return (bool) $this->get(ConfessionColumn::IS_OP_REPLY);
    }

    public function body(): string
    {
        $raw = $this->get(ConfessionColumn::BODY);

        return is_string($raw) ? $raw : '';
    }

    public function upvoteCount(): int
    {
        $raw = $this->get(ConfessionColumn::UPVOTE_COUNT);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function status(): CommentStatus
    {
        $raw = $this->get(ConfessionColumn::STATUS);
        if ($raw instanceof CommentStatus) {
            return $raw;
        }

        return is_string($raw) ? (CommentStatus::tryFrom($raw) ?? CommentStatus::PUBLISHED) : CommentStatus::PUBLISHED;
    }

    public function confession(): Relation
    {
        return $this->belongsTo(Confession::class, ConfessionColumn::CONFESSION_ID, ConfessionColumn::ID);
    }
}
