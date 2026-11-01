<?php

declare(strict_types=1);

namespace Extensions\Notification\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Notification\Entities\NotificationItem;
use Extensions\Notification\Enums\NotificationColumn;

final class NotificationItemRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return NotificationItem::class;
    }

    public function findById(int $id): ?NotificationItem
    {
        $entity = $this->query()->find($id);

        return $entity instanceof NotificationItem ? $entity : null;
    }

    public function findForUser(int $userId, int $limit = 30): EntityCollection
    {
        return $this->query()
            ->where(NotificationColumn::RECIPIENT_USER_ID, $userId)
            ->orderBy(NotificationColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function countUnreadForUser(int $userId): int
    {
        return $this->query()
            ->where(NotificationColumn::RECIPIENT_USER_ID, $userId)
            ->where(NotificationColumn::IS_READ, 0)
            ->count();
    }

    public function markReadForUser(int $id, int $userId): bool
    {
        $item = $this->findById($id);
        if (!$item instanceof NotificationItem || $item->recipientUserId() !== $userId) {
            return false;
        }
        $item->fill([
            NotificationColumn::IS_READ->value => 1,
            NotificationColumn::READ_AT->value => gmdate('Y-m-d H:i:s'),
        ]);
        $item->save();

        return true;
    }

    public function markAllReadForUser(int $userId): int
    {
        $count = 0;
        $unread = $this->query()
            ->where(NotificationColumn::RECIPIENT_USER_ID, $userId)
            ->where(NotificationColumn::IS_READ, 0)
            ->findAll();

        $now = gmdate('Y-m-d H:i:s');
        foreach ($unread as $item) {
            if ($item instanceof NotificationItem) {
                $item->fill([
                    NotificationColumn::IS_READ->value => 1,
                    NotificationColumn::READ_AT->value => $now,
                ]);
                $item->save();
                ++$count;
            }
        }

        return $count;
    }

    public function findRecent(int $limit = 40): EntityCollection
    {
        return $this->query()
            ->orderBy(NotificationColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function save(NotificationItem $item): NotificationItem
    {
        return $item->save();
    }

    public function deleteById(int $id): bool
    {
        $item = $this->findById($id);
        if (!$item instanceof NotificationItem) {
            return false;
        }
        $item->delete();

        return true;
    }
}
