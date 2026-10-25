<?php

declare(strict_types=1);

namespace Extensions\Announcement\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Announcement\AnnouncementProvider;
use Extensions\Announcement\DTO\Request\CreateAnnouncementRequest;
use Extensions\Announcement\DTO\Request\DeleteAnnouncementRequest;
use Extensions\Announcement\DTO\Request\UpdateAnnouncementStatusRequest;
use Extensions\Announcement\DTO\Response\AnnouncementActionResponse;
use Extensions\Announcement\Enums\AnnouncementLang;
use Extensions\Announcement\Enums\AnnouncementPageScope;
use Extensions\Announcement\Enums\AnnouncementPlacement;
use Extensions\Announcement\Enums\AnnouncementRoute;
use Extensions\Announcement\Enums\AnnouncementStatus;
use Extensions\Announcement\Enums\AnnouncementVariant;
use Extensions\Announcement\Services\AnnouncementAdminService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AnnouncementAdminController
{
    public const string ADMIN_VIEW = 'pages/announcement-admin.twig';

    public function __construct(
        private AnnouncementAdminService $adminService,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private ?AuditLoggerInterface $audit = null,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $announcements = $this->adminService->listAllForAdmin($locale);

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => AnnouncementRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(AnnouncementLang::ADMIN_TITLE->value, [], $locale, AnnouncementProvider::VENDOR_NAMESPACE),
                'home_url' => $this->url(RouteName::HOME->value),
                'announcement_store_url' => $this->url(AnnouncementRoute::ADMIN_STORE->value),
                'announcement_status_url' => $this->url(AnnouncementRoute::ADMIN_STATUS->value),
                'announcement_delete_url' => $this->url(AnnouncementRoute::ADMIN_DELETE->value),
                'announcements' => $announcements,
                'variants' => array_map(fn(AnnouncementVariant $v): array => [
                    'value' => $v->value,
                    'label' => $this->translator->get($v->label(), [], $locale, AnnouncementProvider::VENDOR_NAMESPACE),
                ], AnnouncementVariant::cases()),
                'placements' => array_map(fn(AnnouncementPlacement $p): array => [
                    'value' => $p->value,
                    'label' => $this->translator->get($p->label(), [], $locale, AnnouncementProvider::VENDOR_NAMESPACE),
                ], AnnouncementPlacement::cases()),
                'scopes' => array_map(fn(AnnouncementPageScope $s): array => [
                    'value' => $s->value,
                    'label' => $this->translator->get($s->label(), [], $locale, AnnouncementProvider::VENDOR_NAMESPACE),
                ], AnnouncementPageScope::cases()),
                'statuses' => array_map(fn(AnnouncementStatus $st): array => [
                    'value' => $st->value,
                    'label' => $this->translator->get($st->label(), [], $locale, AnnouncementProvider::VENDOR_NAMESPACE),
                ], AnnouncementStatus::cases()),
            ],
        );
    }

    public function store(CreateAnnouncementRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $created = $this->adminService->createAnnouncement($request, $locale);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            null,
            ['extension' => AnnouncementProvider::VENDOR_NAMESPACE, 'action' => AnnouncementRoute::ADMIN_STORE->value, 'slug' => $created['slug'] ?? ''],
            $this->clientIp($httpRequest),
        );

        $dto = new AnnouncementActionResponse(
            action: AnnouncementRoute::ADMIN_STORE->value,
            message: $this->translator->get(AnnouncementLang::MSG_CREATED->value, [], $locale, AnnouncementProvider::VENDOR_NAMESPACE),
            payload: $created,
        );

        return $this->responder->respond($dto, HttpStatus::CREATED);
    }

    public function updateStatus(UpdateAnnouncementStatusRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $updated = $this->adminService->updateStatusAndScope($request, $locale);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            null,
            ['extension' => AnnouncementProvider::VENDOR_NAMESPACE, 'action' => AnnouncementRoute::ADMIN_STATUS->value, 'announcement_id' => $request->announcement_id],
            $this->clientIp($httpRequest),
        );

        $dto = new AnnouncementActionResponse(
            action: AnnouncementRoute::ADMIN_STATUS->value,
            message: $this->translator->get(AnnouncementLang::MSG_UPDATED->value, [], $locale, AnnouncementProvider::VENDOR_NAMESPACE),
            payload: $updated,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function delete(DeleteAnnouncementRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $this->adminService->deleteAnnouncement($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            null,
            ['extension' => AnnouncementProvider::VENDOR_NAMESPACE, 'action' => AnnouncementRoute::ADMIN_DELETE->value, 'announcement_id' => $request->announcement_id],
            $this->clientIp($httpRequest),
        );

        $dto = new AnnouncementActionResponse(
            action: AnnouncementRoute::ADMIN_DELETE->value,
            message: $this->translator->get(AnnouncementLang::MSG_DELETED->value, [], $locale, AnnouncementProvider::VENDOR_NAMESPACE),
            payload: ['announcement_id' => $request->announcement_id],
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    private function url(string $routeName, array $params = []): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, $params, $this->translator->locale());
    }

    private function clientIp(ServerRequestInterface $request): ?string
    {
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
