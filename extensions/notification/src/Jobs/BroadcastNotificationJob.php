<?php

declare(strict_types=1);

namespace Extensions\Notification\Jobs;

use App\Contracts\JobHandlerInterface;
use App\DTO\Queue\JobPayload;
use Extensions\Notification\DTO\Request\BroadcastNotificationRequest;
use Extensions\Notification\Services\NotificationService;

final readonly class BroadcastNotificationJob implements JobHandlerInterface
{
    public const string JOB_KEY = 'notification.broadcast';

    public function __construct(
        private NotificationService $notifications = new NotificationService(),
    ) {}

    public function key(): string
    {
        return self::JOB_KEY;
    }

    public function handle(JobPayload $payload): void
    {
        $data = $payload->payload;
        $title = is_string($data['title'] ?? null) ? $data['title'] : '';
        $body = is_string($data['body'] ?? null) ? $data['body'] : '';
        $targetUrl = is_string($data['target_url'] ?? null) ? $data['target_url'] : '';
        $recipientId = is_int($data['recipient_user_id'] ?? null) ? $data['recipient_user_id'] : 0;

        if ($title === '' || $body === '') {
            return;
        }

        $this->notifications->broadcast(new BroadcastNotificationRequest($title, $body, $recipientId, $targetUrl));
    }
}
