<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionIcon;
use Extensions\Confession\Enums\ConfessionStatus;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::CONFESSIONS)]
#[Fillable(
    ConfessionColumn::SERIAL_CODE,
    ConfessionColumn::SLUG,
    ConfessionColumn::CATEGORY_ID,
    ConfessionColumn::AUTHOR_ROLE_ID,
    ConfessionColumn::AUTHOR_ALIAS,
    ConfessionColumn::TITLE,
    ConfessionColumn::EXCERPT,
    ConfessionColumn::BODY,
    ConfessionColumn::IS_STORY,
    ConfessionColumn::STORY_MOOD,
    ConfessionColumn::STORY_AVATAR_ICON,
    ConfessionColumn::IS_FEATURED,
    ConfessionColumn::IS_EDITOR_PICK,
    ConfessionColumn::POPULAR_PERIOD,
    ConfessionColumn::VIEW_COUNT,
    ConfessionColumn::UPVOTE_COUNT,
    ConfessionColumn::COMMENT_COUNT,
    ConfessionColumn::SHARE_COUNT,
    ConfessionColumn::STATUS,
    ConfessionColumn::MODERATED_BY,
    ConfessionColumn::PUBLISHED_AT,
    ConfessionColumn::VERSION,
)]
#[Hidden(
    ConfessionColumn::MODERATED_BY,
    ConfessionColumn::DELETED_AT,
)]
final class Confession extends BaseEntity
{
    public function serialCode(): string
    {
        $raw = $this->get(ConfessionColumn::SERIAL_CODE);

        return is_string($raw) ? $raw : '';
    }

    public function slug(): string
    {
        $raw = $this->get(ConfessionColumn::SLUG);

        return is_string($raw) ? $raw : '';
    }

    public function categoryId(): int
    {
        $raw = $this->get(ConfessionColumn::CATEGORY_ID);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function authorRoleId(): int
    {
        $raw = $this->get(ConfessionColumn::AUTHOR_ROLE_ID);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function authorAlias(): string
    {
        $raw = $this->get(ConfessionColumn::AUTHOR_ALIAS);

        return is_string($raw) ? $raw : '';
    }

    public function title(): string
    {
        $raw = $this->get(ConfessionColumn::TITLE);

        return is_string($raw) ? $raw : '';
    }

    public function excerpt(): string
    {
        $raw = $this->get(ConfessionColumn::EXCERPT);

        return is_string($raw) ? $raw : '';
    }

    public function body(): string
    {
        $raw = $this->get(ConfessionColumn::BODY);

        return is_string($raw) ? $raw : '';
    }

    public function isStory(): bool
    {
        return (bool) $this->get(ConfessionColumn::IS_STORY);
    }

    public function storyMood(): string
    {
        $raw = $this->get(ConfessionColumn::STORY_MOOD);

        return is_string($raw) ? $raw : 'warm';
    }

    public function storyAvatarIcon(): string
    {
        $raw = $this->get(ConfessionColumn::STORY_AVATAR_ICON);

        return is_string($raw) ? $raw : ConfessionIcon::DEFAULT_ROLE->value;
    }

    public function isFeatured(): bool
    {
        return (bool) $this->get(ConfessionColumn::IS_FEATURED);
    }

    public function isEditorPick(): bool
    {
        return (bool) $this->get(ConfessionColumn::IS_EDITOR_PICK);
    }

    public function popularPeriod(): string
    {
        $raw = $this->get(ConfessionColumn::POPULAR_PERIOD);

        return is_string($raw) ? $raw : 'today';
    }

    public function viewCount(): int
    {
        $raw = $this->get(ConfessionColumn::VIEW_COUNT);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function upvoteCount(): int
    {
        $raw = $this->get(ConfessionColumn::UPVOTE_COUNT);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function commentCount(): int
    {
        $raw = $this->get(ConfessionColumn::COMMENT_COUNT);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function shareCount(): int
    {
        $raw = $this->get(ConfessionColumn::SHARE_COUNT);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function status(): ConfessionStatus
    {
        $raw = $this->get(ConfessionColumn::STATUS);
        if ($raw instanceof ConfessionStatus) {
            return $raw;
        }

        return is_string($raw) ? (ConfessionStatus::tryFrom($raw) ?? ConfessionStatus::PENDING) : ConfessionStatus::PENDING;
    }

    public function publishedAt(): ?string
    {
        $raw = $this->get(ConfessionColumn::PUBLISHED_AT);

        return is_string($raw) && $raw !== '' ? $raw : null;
    }

    public function category(): Relation
    {
        return $this->belongsTo(Category::class, ConfessionColumn::CATEGORY_ID, ConfessionColumn::ID);
    }

    public function authorRole(): Relation
    {
        return $this->belongsTo(AuthorRole::class, ConfessionColumn::AUTHOR_ROLE_ID, ConfessionColumn::ID);
    }

    public function comments(): Relation
    {
        return $this->hasMany(Comment::class, ConfessionColumn::CONFESSION_ID, ConfessionColumn::ID);
    }

    public function tags(): Relation
    {
        return $this->belongsToMany(
            Tag::class,
            ConfessionTag::class,
            ConfessionColumn::CONFESSION_ID,
            ConfessionColumn::TAG_ID,
        );
    }
}
