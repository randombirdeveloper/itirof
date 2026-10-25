<?php

declare(strict_types=1);

namespace Extensions\Ship\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Ship\DTO\Request\ToggleShipNameRequest;
use Extensions\Ship\DTO\Request\UpdateShipSettingsRequest;
use Extensions\Ship\DTO\Request\UpdateShipStatusRequest;
use Extensions\Ship\DTO\Response\ShipActionResponse;
use Extensions\Ship\Enums\ShipLang;
use Extensions\Ship\Enums\ShipRoute;
use Extensions\Ship\Enums\ShipStatus;
use Extensions\Ship\Services\ShipService;
use Extensions\Ship\ShipProvider;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class ShipAdminController
{
    public const string ADMIN_VIEW = 'pages/ship-admin.twig';

    public function __construct(
        private ShipService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private ?AuditLoggerInterface $audit = null,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->service->listForAdmin();

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => ShipRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(ShipLang::ADMIN_TITLE->value, [], $locale, ShipProvider::VENDOR_NAMESPACE),
                'home_url' => $this->url(RouteName::HOME->value),
                'ship_status_url' => $this->url(ShipRoute::ADMIN_STATUS->value),
                'ship_name_toggle_url' => $this->url(ShipRoute::ADMIN_NAME_TOGGLE->value),
                'ship_settings_url' => $this->url(ShipRoute::ADMIN_SETTINGS->value),
                'ships' => $data['ships'] ?? [],
                'names' => $data['names'] ?? [],
                'male_total' => $data['male_total'] ?? 1000,
                'female_total' => $data['female_total'] ?? 1000,
                'settings' => $data['settings'] ?? ['enabled' => true, 'require_moderation' => false],
                'statuses' => array_map(fn(ShipStatus $s): array => [
                    'value' => $s->value,
                    'label' => $this->translator->get($s->label(), [], $locale, ShipProvider::VENDOR_NAMESPACE),
                ], ShipStatus::cases()),
            ],
        );
    }

    public function updateStatus(UpdateShipStatusRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $updated = $this->service->updateStatus($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            null,
            ['extension' => ShipProvider::VENDOR_NAMESPACE, 'action' => ShipRoute::ADMIN_STATUS->value, 'ship_id' => $request->ship_id],
            $this->clientIp($httpRequest),
        );

        $dto = new ShipActionResponse(
            action: ShipRoute::ADMIN_STATUS->value,
            message: $this->translator->get(ShipLang::MSG_STATUS_UPDATED->value, [], $locale, ShipProvider::VENDOR_NAMESPACE),
            payload: $updated,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function toggleName(ToggleShipNameRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $updated = $this->service->toggleName($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            null,
            ['extension' => ShipProvider::VENDOR_NAMESPACE, 'action' => ShipRoute::ADMIN_NAME_TOGGLE->value, 'name_id' => $request->name_id],
            $this->clientIp($httpRequest),
        );

        $dto = new ShipActionResponse(
            action: ShipRoute::ADMIN_NAME_TOGGLE->value,
            message: $this->translator->get(ShipLang::MSG_NAME_TOGGLED->value, [], $locale, ShipProvider::VENDOR_NAMESPACE),
            payload: $updated,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function updateSettings(UpdateShipSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $settings = $this->service->updateSettings($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            null,
            ['extension' => ShipProvider::VENDOR_NAMESPACE, 'action' => ShipRoute::ADMIN_SETTINGS->value],
            $this->clientIp($httpRequest),
        );

        $dto = new ShipActionResponse(
            action: ShipRoute::ADMIN_SETTINGS->value,
            message: $this->translator->get(ShipLang::MSG_SETTINGS_SAVED->value, [], $locale, ShipProvider::VENDOR_NAMESPACE),
            payload: $settings,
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
