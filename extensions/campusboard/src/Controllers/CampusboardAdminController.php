<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Campusboard\CampusboardProvider;
use Extensions\Campusboard\DTO\Request\DeleteCampusboardListingRequest;
use Extensions\Campusboard\DTO\Request\ResolveCampusboardListingRequest;
use Extensions\Campusboard\DTO\Request\UpdateCampusboardListingRequest;
use Extensions\Campusboard\DTO\Response\CampusboardActionResponse;
use Extensions\Campusboard\Enums\CampusboardLang;
use Extensions\Campusboard\Enums\CampusboardRoute;
use Extensions\Campusboard\Services\CampusboardService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class CampusboardAdminController
{
    public const string ADMIN_VIEW = 'admin/campusboard-admin.twig';

    public function __construct(
        private CampusboardService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->service->listBoard();

        return $this->view->renderResponse(self::ADMIN_VIEW, [
            'page_name' => CampusboardRoute::ADMIN_INDEX->value,
            'page_title' => $this->translator->get(CampusboardLang::ADMIN_TITLE->value, [], $locale, CampusboardProvider::VENDOR_NAMESPACE),
            'page_subtitle' => $this->translator->get(CampusboardLang::ADMIN_SUBTITLE->value, [], $locale, CampusboardProvider::VENDOR_NAMESPACE),
            'page_icon' => CampusboardRoute::ADMIN_INDEX->icon(),
            'listings' => $data['listings'],
            'locale' => $locale->value,
        ]);
    }

    public function resolve(ResolveCampusboardListingRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->toggleResolve($request);
        $message = $this->translator->get(CampusboardLang::FLASH_LISTING_SAVED->value, [], $locale, CampusboardProvider::VENDOR_NAMESPACE);
        $dto = new CampusboardActionResponse(CampusboardRoute::ADMIN_RESOLVE->value, $message, $saved);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $this->adminUrl(), $this->session, $message);
    }

    public function update(UpdateCampusboardListingRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->updateListing($request);
        $message = $this->translator->get(CampusboardLang::FLASH_LISTING_SAVED->value, [], $locale, CampusboardProvider::VENDOR_NAMESPACE);
        $dto = new CampusboardActionResponse(CampusboardRoute::ADMIN_UPDATE->value, $message, $saved);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $this->adminUrl(), $this->session, $message);
    }

    public function delete(DeleteCampusboardListingRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $this->service->deleteListing($request);
        $message = $this->translator->get(CampusboardLang::FLASH_LISTING_DELETED->value, [], $locale, CampusboardProvider::VENDOR_NAMESPACE);
        $dto = new CampusboardActionResponse(CampusboardRoute::ADMIN_DELETE->value, $message, ['id' => $request->listing_id]);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $this->adminUrl(), $this->session, $message);
    }

    private function adminUrl(): string
    {
        if ($this->router === null || !isset($this->router->routes()[CampusboardRoute::ADMIN_INDEX->value])) {
            return '';
        }

        return $this->router->url(CampusboardRoute::ADMIN_INDEX->value, [], $this->translator->locale());
    }
}
