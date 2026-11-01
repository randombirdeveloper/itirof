<?php

declare(strict_types=1);

namespace Extensions\Notification\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Notification\DTO\Request\BroadcastNotificationRequest;
use Extensions\Notification\DTO\Request\UpdateNotificationSettingsRequest;
use Extensions\Notification\DTO\Response\NotificationActionResponse;
use Extensions\Notification\Enums\NotificationLang;
use Extensions\Notification\Enums\NotificationRoute;
use Extensions\Notification\NotificationProvider;
use Extensions\Notification\Services\NotificationService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class NotificationAdminController
{
    public const string ADMIN_VIEW = 'admin/notification-admin.twig';

    public function __construct(
        private NotificationService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private ?AuditLoggerInterface $audit = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->service->listForAdmin();

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => NotificationRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(NotificationLang::ADMIN_TITLE->value, [], $locale, NotificationProvider::VENDOR_NAMESPACE),
                'page_subtitle' => $this->translator->get(NotificationLang::ADMIN_SUBTITLE->value, [], $locale, NotificationProvider::VENDOR_NAMESPACE),
                'page_icon' => NotificationRoute::ADMIN_INDEX->icon(),
                'recent' => $data['recent'],
                'settings' => $data['settings'],
                'locale' => $locale->value,
            ],
        );
    }

    public function broadcast(BroadcastNotificationRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $sent = $this->service->broadcast($request);
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'notification.broadcast', 'sent' => $sent]);

        $locale = $this->translator->locale();
        $msg = $this->translator->get(NotificationLang::FLASH_BROADCAST_SENT->value, [], $locale, NotificationProvider::VENDOR_NAMESPACE);
        $dto = new NotificationActionResponse(NotificationRoute::ADMIN_BROADCAST->value, $msg, ['sent_count' => $sent]);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::CREATED,
            $this->url(NotificationRoute::ADMIN_INDEX->value),
            $this->session,
            $msg,
        );
    }

    public function updateSettings(UpdateNotificationSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $settings = $this->service->updateSettings($request);
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'notification.settings']);

        $locale = $this->translator->locale();
        $msg = $this->translator->get(NotificationLang::FLASH_SETTINGS_SAVED->value, [], $locale, NotificationProvider::VENDOR_NAMESPACE);
        $dto = new NotificationActionResponse(NotificationRoute::ADMIN_SETTINGS->value, $msg, $settings);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(NotificationRoute::ADMIN_INDEX->value),
            $this->session,
            $msg,
        );
    }

    public function delete(\Extensions\Notification\DTO\Request\DeleteNotificationItemRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->service->deleteItem($request);
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'notification.delete', 'id' => $request->id]);

        $locale = $this->translator->locale();
        $msg = $this->translator->get(NotificationLang::FLASH_DELETED->value, [], $locale, NotificationProvider::VENDOR_NAMESPACE);
        $dto = new NotificationActionResponse(NotificationRoute::ADMIN_DELETE->value, $msg, ['id' => $request->id]);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(NotificationRoute::ADMIN_INDEX->value),
            $this->session,
            $msg,
        );
    }

    private function actorId(ServerRequestInterface $request): ?int
    {
        $id = $request->getAttribute('auth_user_id');

        return is_int($id) && $id > 0 ? $id : null;
    }

    private function url(string $routeName, array $params = []): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, $params, $this->translator->locale());
    }
}
