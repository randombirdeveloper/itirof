<?php

declare(strict_types=1);

namespace Extensions\Notification\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Notification\Enums\NotificationColumn;
use Extensions\Notification\Enums\NotificationTable;

#[Table(NotificationTable::NOTIFICATIONS)]
#[Fillable(
    NotificationColumn::RECIPIENT_USER_ID,
    NotificationColumn::TYPE,
    NotificationColumn::TITLE,
    NotificationColumn::BODY,
    NotificationColumn::TARGET_URL,
    NotificationColumn::IS_READ,
    NotificationColumn::READ_AT,
)]
#[Hidden]
final class NotificationItem extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function recipientUserId(): int
    {
        $val = $this->get(NotificationColumn::RECIPIENT_USER_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function type(): string
    {
        $val = $this->get(NotificationColumn::TYPE);

        return is_string($val) ? $val : 'system';
    }

    public function title(): string
    {
        $val = $this->get(NotificationColumn::TITLE);

        return is_string($val) ? $val : '';
    }

    public function body(): string
    {
        $val = $this->get(NotificationColumn::BODY);

        return is_string($val) ? $val : '';
    }

    public function targetUrl(): ?string
    {
        $val = $this->get(NotificationColumn::TARGET_URL);

        return is_string($val) && $val !== '' ? $val : null;
    }

    public function isRead(): bool
    {
        $val = $this->get(NotificationColumn::IS_READ);

        return (is_numeric($val) ? (int) $val : 0) === 1;
    }

    public function createdAt(): string
    {
        $val = $this->get(NotificationColumn::CREATED_AT);

        return is_string($val) ? $val : '';
    }
}

