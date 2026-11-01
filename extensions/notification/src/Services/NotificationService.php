<?php

declare(strict_types=1);

namespace Extensions\Notification\Services;

use App\Contracts\UserRepositoryInterface;
use App\Entities\User;
use App\Repositories\UserRepository;
use Extensions\Notification\DTO\Request\BroadcastNotificationRequest;
use Extensions\Notification\DTO\Request\UpdateNotificationPreferencesRequest;
use Extensions\Notification\DTO\Request\UpdateNotificationSettingsRequest;
use Extensions\Notification\Entities\NotificationItem;
use Extensions\Notification\Enums\NotificationColumn;
use Extensions\Notification\Repositories\NotificationItemRepository;
use Extensions\Notification\Repositories\NotificationPreferenceRepository;
use Extensions\Notification\Repositories\NotificationSettingRepository;

final readonly class NotificationService
{
    public function __construct(
        private NotificationItemRepository $items = new NotificationItemRepository(),
        private NotificationPreferenceRepository $preferences = new NotificationPreferenceRepository(),
        private NotificationSettingRepository $settings = new NotificationSettingRepository(),
        private UserRepositoryInterface $users = new UserRepository(),
    ) {}

    public function dispatch(int $recipientUserId, string $type, string $title, string $body, ?string $targetUrl = null): ?NotificationItem
    {
        if ($recipientUserId <= 0) {
            return null;
        }
        $map = $this->settings->getMap();
        if ($this->settings->str($map, 'enabled', '1') !== '1') {
            return null;
        }

        $pref = $this->preferences->findByUserId($recipientUserId);
        if ($pref !== null) {
            if ($type === 'comment' && $pref->muteComments()) {
                return null;
            }
            if ($type === 'reaction' && $pref->muteReactions()) {
                return null;
            }
            if ($type === 'system' && $pref->muteSystem()) {
                return null;
            }
        }

        $safeTargetUrl = null;
        if ($targetUrl !== null) {
            $cleanedUrl = (string) preg_replace('/[\x00-\x1F\x7F]/', '', trim($targetUrl));
            if ($cleanedUrl !== '' && (str_starts_with($cleanedUrl, '/') || preg_match('#^https?://#i', $cleanedUrl) === 1)) {
                $safeTargetUrl = substr($cleanedUrl, 0, 255);
            }
        }

        return $this->items->save(new NotificationItem([
            NotificationColumn::RECIPIENT_USER_ID->value => $recipientUserId,
            NotificationColumn::TYPE->value => substr(trim($type), 0, 48),
            NotificationColumn::TITLE->value => substr(trim($title), 0, 255),
            NotificationColumn::BODY->value => trim($body),
            NotificationColumn::TARGET_URL->value => $safeTargetUrl,
            NotificationColumn::IS_READ->value => 0,
            NotificationColumn::READ_AT->value => null,
        ]));
    }

    public function feedForUser(int $userId): array
    {
        $rows = [];
        foreach ($this->items->findForUser($userId, 25) as $item) {
            if ($item instanceof NotificationItem) {
                $rows[] = [
                    'id' => (int) ($item->id() ?? 0),
                    'type' => $item->type(),
                    'title' => $item->title(),
                    'body' => $item->body(),
                    'target_url' => $item->targetUrl(),
                    'is_read' => $item->isRead(),
                    'created_at' => $item->createdAt(),
                ];
            }
        }
        $unreadCount = $this->items->countUnreadForUser($userId);
        $etag = '"' . substr(hash('sha256', $userId . ':' . $unreadCount . ':' . count($rows)), 0, 16) . '"';

        return [
            'unread_count' => $unreadCount,
            'items' => $rows,
            'etag' => $etag,
        ];
    }

    public function markRead(int $id, int $userId): bool
    {
        return $this->items->markReadForUser($id, $userId);
    }

    public function markAllRead(int $userId): int
    {
        return $this->items->markAllReadForUser($userId);
    }

    public function updatePreferences(int $userId, UpdateNotificationPreferencesRequest $request): array
    {
        $pref = $this->preferences->upsertForUser(
            $userId,
            $request->mute_comments === 1 ? 1 : 0,
            $request->mute_reactions === 1 ? 1 : 0,
            $request->mute_system === 1 ? 1 : 0,
        );

        return [
            'mute_comments' => $pref->muteComments(),
            'mute_reactions' => $pref->muteReactions(),
            'mute_system' => $pref->muteSystem(),
        ];
    }

    public function broadcast(BroadcastNotificationRequest $request): int
    {
        $targetUrl = trim($request->target_url) !== '' ? trim($request->target_url) : null;
        if ($request->recipient_user_id > 0) {
            $created = $this->dispatch($request->recipient_user_id, 'system', $request->title, $request->body, $targetUrl);

            return $created !== null ? 1 : 0;
        }

        $sent = 0;
        foreach ($this->users->findAllWithRoles() as $user) {
            if ($user instanceof User && $user->id() !== null) {
                $created = $this->dispatch((int) $user->id(), 'system', $request->title, $request->body, $targetUrl);
                if ($created !== null) {
                    ++$sent;
                }
            }
        }

        return $sent;
    }

    public function getSettings(): array
    {
        $map = $this->settings->getMap();

        return [
            'enabled' => $this->settings->str($map, 'enabled', '1') === '1',
            'poll_interval_seconds' => max(10, min(300, $this->settings->num($map, 'poll_interval_seconds', 30))),
        ];
    }

    public function updateSettings(UpdateNotificationSettingsRequest $request): array
    {
        $this->settings->upsert('enabled', $request->enabled === 1 ? '1' : '0');
        $this->settings->upsert('poll_interval_seconds', (string) max(10, min(300, $request->poll_interval_seconds)));

        return $this->getSettings();
    }

    public function listForAdmin(): array
    {
        $recent = [];
        foreach ($this->items->findRecent(40) as $item) {
            if ($item instanceof NotificationItem) {
                $recent[] = [
                    'id' => (int) ($item->id() ?? 0),
                    'recipient_user_id' => $item->recipientUserId(),
                    'type' => $item->type(),
                    'title' => $item->title(),
                    'is_read' => $item->isRead(),
                    'created_at' => $item->createdAt(),
                ];
            }
        }

        return [
            'recent' => $recent,
            'settings' => $this->getSettings(),
        ];
    }

    public function deleteItem(\Extensions\Notification\DTO\Request\DeleteNotificationItemRequest $request): void
    {
        $this->items->deleteById($request->id);
    }
}
