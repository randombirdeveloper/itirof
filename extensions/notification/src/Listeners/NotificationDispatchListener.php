<?php

declare(strict_types=1);

namespace Extensions\Notification\Listeners;

use App\Contracts\ActionListenerInterface;
use App\Hooks\HookContext;
use Extensions\Notification\Services\NotificationService;

final readonly class NotificationDispatchListener implements ActionListenerInterface
{
    public function __construct(
        private NotificationService $service = new NotificationService(),
    ) {}

    public function handle(HookContext $context): string
    {
        $rawRecipient = $context->get('recipient_user_id', 0);
        $recipientId = is_numeric($rawRecipient) ? (int) $rawRecipient : 0;
        $type = $context->getString('type', 'system');
        $title = $context->getString('title', $context->getString('title_key', ''));
        $body = $context->getString('body', $context->getString('body_key', ''));
        $targetUrl = $context->getString('target_url', '');

        if ($recipientId > 0 && $title !== '') {
            $this->service->dispatch($recipientId, $type, $title, $body, $targetUrl !== '' ? $targetUrl : null);
        }

        return '';
    }
}
