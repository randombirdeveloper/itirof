<?php

declare(strict_types=1);

namespace Extensions\Versus\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Versus\DTO\Request\DeleteVersusDuelRequest;
use Extensions\Versus\DTO\Request\StoreVersusDuelRequest;
use Extensions\Versus\DTO\Request\UpdateVersusDuelRequest;
use Extensions\Versus\DTO\Response\VersusActionResponse;
use Extensions\Versus\Enums\VersusLang;
use Extensions\Versus\Enums\VersusRoute;
use Extensions\Versus\Services\VersusService;
use Extensions\Versus\VersusProvider;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class VersusAdminController
{
    public const string ADMIN_VIEW = 'admin/versus-admin.twig';

    public function __construct(
        private VersusService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->service->listDuels();

        return $this->view->renderResponse(self::ADMIN_VIEW, [
            'page_name' => VersusRoute::ADMIN_INDEX->value,
            'page_title' => $this->translator->get(VersusLang::ADMIN_TITLE->value, [], $locale, VersusProvider::VENDOR_NAMESPACE),
            'page_subtitle' => $this->translator->get(VersusLang::ADMIN_SUBTITLE->value, [], $locale, VersusProvider::VENDOR_NAMESPACE),
            'page_icon' => VersusRoute::ADMIN_INDEX->icon(),
            'duels' => $data['duels'],
            'locale' => $locale->value,
        ]);
    }

    public function store(StoreVersusDuelRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->storeDuel($request);
        $message = $this->translator->get(VersusLang::FLASH_DUEL_SAVED->value, [], $locale, VersusProvider::VENDOR_NAMESPACE);
        $dto = new VersusActionResponse(VersusRoute::ADMIN_STORE->value, $message, $saved);
        $url = $this->router !== null && isset($this->router->routes()[VersusRoute::ADMIN_INDEX->value])
            ? $this->router->url(VersusRoute::ADMIN_INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::CREATED, $url, $this->session, $message);
    }

    public function update(UpdateVersusDuelRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->updateDuel($request);
        $message = $this->translator->get(VersusLang::FLASH_DUEL_SAVED->value, [], $locale, VersusProvider::VENDOR_NAMESPACE);
        $dto = new VersusActionResponse(VersusRoute::ADMIN_UPDATE->value, $message, $saved);
        $url = $this->router !== null && isset($this->router->routes()[VersusRoute::ADMIN_INDEX->value])
            ? $this->router->url(VersusRoute::ADMIN_INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $url, $this->session, $message);
    }

    public function delete(DeleteVersusDuelRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $this->service->deleteDuel($request);
        $message = $this->translator->get(VersusLang::FLASH_DUEL_DELETED->value, [], $locale, VersusProvider::VENDOR_NAMESPACE);
        $dto = new VersusActionResponse(VersusRoute::ADMIN_DELETE->value, $message, ['id' => $request->duel_id]);
        $url = $this->router !== null && isset($this->router->routes()[VersusRoute::ADMIN_INDEX->value])
            ? $this->router->url(VersusRoute::ADMIN_INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $url, $this->session, $message);
    }
}
