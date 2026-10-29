<?php

declare(strict_types=1);

namespace Extensions\Notification\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Notification\Entities\NotificationPreference;
use Extensions\Notification\Enums\NotificationColumn;

final class NotificationPreferenceRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return NotificationPreference::class;
    }

    public function findByUserId(int $userId): ?NotificationPreference
    {
        $entity = $this->query()->where(NotificationColumn::USER_ID, $userId)->first();

        return $entity instanceof NotificationPreference ? $entity : null;
    }

    public function upsertForUser(int $userId, int $muteComments, int $muteReactions, int $muteSystem): NotificationPreference
    {
        $existing = $this->findByUserId($userId);
        if ($existing instanceof NotificationPreference) {
            $existing->fill([
                NotificationColumn::MUTE_COMMENTS->value => $muteComments,
                NotificationColumn::MUTE_REACTIONS->value => $muteReactions,
                NotificationColumn::MUTE_SYSTEM->value => $muteSystem,
            ]);

            return $existing->save();
        }

        return (new NotificationPreference([
            NotificationColumn::USER_ID->value => $userId,
            NotificationColumn::MUTE_COMMENTS->value => $muteComments,
            NotificationColumn::MUTE_REACTIONS->value => $muteReactions,
            NotificationColumn::MUTE_SYSTEM->value => $muteSystem,
        ]))->save();
    }
}

