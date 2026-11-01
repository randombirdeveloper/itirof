<?php

declare(strict_types=1);

namespace Extensions\Ship\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Ship\DTO\Request\DeleteShipNameRequest;
use Extensions\Ship\DTO\Request\DeleteShipPairRequest;
use Extensions\Ship\DTO\Request\StoreShipNameRequest;
use Extensions\Ship\DTO\Request\ToggleShipNameRequest;
use Extensions\Ship\DTO\Request\UpdateShipNameRequest;
use Extensions\Ship\DTO\Request\UpdateShipSettingsRequest;
use Extensions\Ship\DTO\Request\UpdateShipStatusRequest;
use Extensions\Ship\DTO\Response\ShipActionResponse;
use Extensions\Ship\Enums\ShipGender;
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
        private ?SessionInterface $session = null,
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
                'ship_pair_delete_url' => $this->url(ShipRoute::ADMIN_PAIR_DELETE->value),
                'ship_name_store_url' => $this->url(ShipRoute::ADMIN_NAME_STORE->value),
                'ship_name_update_url' => $this->url(ShipRoute::ADMIN_NAME_UPDATE->value),
                'ship_name_delete_url' => $this->url(ShipRoute::ADMIN_NAME_DELETE->value),
                'ship_name_toggle_url' => $this->url(ShipRoute::ADMIN_NAME_TOGGLE->value),
                'ship_settings_url' => $this->url(ShipRoute::ADMIN_SETTINGS->value),
                'ships' => $data['ships'] ?? [],
                'names' => $data['names'] ?? [],
                'male_total' => $data['male_total'] ?? 1000,
                'female_total' => $data['female_total'] ?? 1000,
                'settings' => $data['settings'] ?? ['enabled' => true, 'require_moderation' => false],
                'statuses' => array_map(fn(ShipStatus $s): array => ['value' => $s->value, 'label' => $this->translator->get($s->label(), [], $locale, ShipProvider::VENDOR_NAMESPACE)], ShipStatus::cases()),
                'genders' => array_map(fn(ShipGender $g): array => ['value' => $g->value, 'label' => $this->translator->get($g->label(), [], $locale, ShipProvider::VENDOR_NAMESPACE)], ShipGender::cases()),
            ],
        );
    }

    public function updateStatus(UpdateShipStatusRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        return $this->finishAction($httpRequest, ShipRoute::ADMIN_STATUS, ShipLang::MSG_STATUS_UPDATED, $this->service->updateStatus($request), ['ship_id' => $request->ship_id]);
    }

    public function deletePair(DeleteShipPairRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->service->deletePair($request);

        return $this->finishAction($httpRequest, ShipRoute::ADMIN_PAIR_DELETE, ShipLang::MSG_PAIR_DELETED, ['ship_id' => $request->ship_id], ['ship_id' => $request->ship_id]);
    }

    public function storeName(StoreShipNameRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $created = $this->service->createName($request);

        return $this->finishAction($httpRequest, ShipRoute::ADMIN_NAME_STORE, ShipLang::MSG_NAME_CREATED, $created, ['name_id' => $created['id'] ?? 0], HttpStatus::CREATED);
    }

    public function updateName(UpdateShipNameRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        return $this->finishAction($httpRequest, ShipRoute::ADMIN_NAME_UPDATE, ShipLang::MSG_NAME_UPDATED, $this->service->updateName($request), ['name_id' => $request->name_id]);
    }

    public function deleteName(DeleteShipNameRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->service->deleteName($request);

        return $this->finishAction($httpRequest, ShipRoute::ADMIN_NAME_DELETE, ShipLang::MSG_NAME_DELETED, ['name_id' => $request->name_id], ['name_id' => $request->name_id]);
    }

    public function toggleName(ToggleShipNameRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        return $this->finishAction($httpRequest, ShipRoute::ADMIN_NAME_TOGGLE, ShipLang::MSG_NAME_TOGGLED, $this->service->toggleName($request), ['name_id' => $request->name_id]);
    }

    public function updateSettings(UpdateShipSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        return $this->finishAction($httpRequest, ShipRoute::ADMIN_SETTINGS, ShipLang::MSG_SETTINGS_SAVED, $this->service->updateSettings($request));
    }

    private function finishAction(ServerRequestInterface $httpRequest, ShipRoute $route, ShipLang $msgKey, array $payload, array $auditExtra = [], HttpStatus $status = HttpStatus::OK): ResponseInterface
    {
        $locale = $this->translator->locale();
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            $this->actorId($httpRequest),
            array_merge(['extension' => ShipProvider::VENDOR_NAMESPACE, 'action' => $route->value], $auditExtra),
            $this->clientIp($httpRequest),
        );
        $message = $this->translator->get($msgKey->value, [], $locale, ShipProvider::VENDOR_NAMESPACE);
        $dto = new ShipActionResponse(action: $route->value, message: $message, payload: $payload);

        return $this->responder->respondOrRedirect($httpRequest, $dto, $status, $this->url(ShipRoute::ADMIN_INDEX->value), $this->session, $message);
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

    private function clientIp(ServerRequestInterface $request): ?string
    {
        $attrIp = $request->getAttribute('client_ip');
        if (is_string($attrIp) && $attrIp !== '') {
            return $attrIp;
        }
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
