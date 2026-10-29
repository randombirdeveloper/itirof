<?php

declare(strict_types=1);

namespace Extensions\Notification\Controllers;

use App\Contracts\AuthServiceInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Exceptions\AuthenticationException;
use App\Http\JsonResponder;
use App\Http\Message\Response;
use App\Http\Message\Stream;
use Extensions\Notification\DTO\Request\MarkNotificationReadRequest;
use Extensions\Notification\DTO\Request\UpdateNotificationPreferencesRequest;
use Extensions\Notification\DTO\Response\NotificationActionResponse;
use Extensions\Notification\Enums\NotificationLang;
use Extensions\Notification\Enums\NotificationRoute;
use Extensions\Notification\NotificationProvider;
use Extensions\Notification\Services\NotificationService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class NotificationController
{
    public function __construct(
        private NotificationService $service,
        private TranslatorInterface $translator,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
        private ?AuthServiceInterface $auth = null,
    ) {}

    public function feed(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $userId = $this->requireUserId($httpRequest);
        $feed = $this->service->feedForUser($userId);
        $etag = is_string($feed['etag'] ?? null) ? $feed['etag'] : '';

        $ifNoneMatch = trim($httpRequest->getHeaderLine('If-None-Match'));
        if ($etag !== '' && $ifNoneMatch === $etag) {
            return new Response(304, ['ETag' => $etag], new Stream(''));
        }

        $dto = new NotificationActionResponse(
            NotificationRoute::FEED->value,
            'ok',
            [
                'unread_count' => $feed['unread_count'],
                'items' => $feed['items'],
            ],
        );

        return $this->responder->respond($dto, HttpStatus::OK)->withHeader('ETag', $etag);
    }

    public function markRead(MarkNotificationReadRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $userId = $this->requireUserId($httpRequest);
        $marked = $this->service->markRead($request->id, $userId);
        $msg = $this->translator->get(NotificationLang::FLASH_UPDATED->value, [], $this->translator->locale(), NotificationProvider::VENDOR_NAMESPACE);
        $dto = new NotificationActionResponse(NotificationRoute::READ->value, $msg, ['id' => $request->id, 'marked' => $marked]);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, '/', $this->session, $msg);
    }

    public function markAllRead(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $userId = $this->requireUserId($httpRequest);
        $count = $this->service->markAllRead($userId);
        $msg = $this->translator->get(NotificationLang::FLASH_UPDATED->value, [], $this->translator->locale(), NotificationProvider::VENDOR_NAMESPACE);
        $dto = new NotificationActionResponse(NotificationRoute::READ_ALL->value, $msg, ['marked_count' => $count]);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, '/', $this->session, $msg);
    }

    public function updatePreferences(UpdateNotificationPreferencesRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $userId = $this->requireUserId($httpRequest);
        $prefs = $this->service->updatePreferences($userId, $request);
        $msg = $this->translator->get(NotificationLang::FLASH_UPDATED->value, [], $this->translator->locale(), NotificationProvider::VENDOR_NAMESPACE);
        $dto = new NotificationActionResponse(NotificationRoute::PREFERENCES->value, $msg, $prefs);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, '/', $this->session, $msg);
    }

    private function requireUserId(ServerRequestInterface $request): int
    {
        $attrId = $request->getAttribute('user_id') ?? $request->getAttribute('auth_user_id');
        if (is_int($attrId) && $attrId > 0) {
            return $attrId;
        }
        $currentId = $this->auth?->currentUser()?->id();
        if (is_int($currentId) && $currentId > 0) {
            return $currentId;
        }

        throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
    }
}
