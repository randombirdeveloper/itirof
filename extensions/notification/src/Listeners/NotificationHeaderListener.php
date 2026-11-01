<?php

declare(strict_types=1);

namespace Extensions\Notification\Listeners;

use App\Contracts\ActionListenerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\ViewRendererInterface;
use App\Hooks\HookContext;
use Extensions\Notification\Services\NotificationService;

final readonly class NotificationHeaderListener implements ActionListenerInterface
{
    public function __construct(
        private NotificationService $service,
        private ViewRendererInterface $view,
        private ?AuthServiceInterface $auth = null,
    ) {}

    public function handle(HookContext $context): string
    {
        $location = $context->get('location');
        if (!is_string($location) || !in_array($location, ['desktop', 'mobile', 'header', 'header_actions'], true)) {
            return '';
        }

        $user = $this->auth?->currentUser();
        if ($user === null || $user->id() === null) {
            return '';
        }

        $feed = $this->service->feedForUser((int) $user->id());
        $settings = $this->service->getSettings();
        if (!$settings['enabled']) {
            return '';
        }

        return $this->view->render('partials/notification-bell.twig', [
            'unread_count' => $feed['unread_count'],
            'notifications' => $feed['items'],
            'poll_interval' => $settings['poll_interval_seconds'],
        ]);
    }
}
