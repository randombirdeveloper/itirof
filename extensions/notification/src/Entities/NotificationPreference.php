<?php

declare(strict_types=1);

namespace Extensions\Notification\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Notification\Enums\NotificationColumn;
use Extensions\Notification\Enums\NotificationTable;

#[Table(NotificationTable::PREFERENCES)]
#[Fillable(
    NotificationColumn::USER_ID,
    NotificationColumn::MUTE_COMMENTS,
    NotificationColumn::MUTE_REACTIONS,
    NotificationColumn::MUTE_SYSTEM,
)]
#[Hidden]
final class NotificationPreference extends BaseEntity
{
    public static function usesTimestamps(): bool
    {
        return false;
    }

    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function userId(): int
    {
        $val = $this->get(NotificationColumn::USER_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function muteComments(): bool
    {
        $val = $this->get(NotificationColumn::MUTE_COMMENTS);

        return (is_numeric($val) ? (int) $val : 0) === 1;
    }

    public function muteReactions(): bool
    {
        $val = $this->get(NotificationColumn::MUTE_REACTIONS);

        return (is_numeric($val) ? (int) $val : 0) === 1;
    }

    public function muteSystem(): bool
    {
        $val = $this->get(NotificationColumn::MUTE_SYSTEM);

        return (is_numeric($val) ? (int) $val : 0) === 1;
    }
}

