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
use Extensions\Campusboard\DTO\Request\StoreCampusboardListingRequest;
use Extensions\Campusboard\DTO\Response\CampusboardActionResponse;
use Extensions\Campusboard\Enums\CampusboardLang;
use Extensions\Campusboard\Enums\CampusboardRoute;
use Extensions\Campusboard\Services\CampusboardService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class CampusboardController
{
    public const string PUBLIC_VIEW = 'pages/campusboard-index.twig';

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

        return $this->view->renderResponse(self::PUBLIC_VIEW, [
            'page_title' => $this->translator->get(CampusboardLang::UI_TITLE->value, [], $locale, CampusboardProvider::VENDOR_NAMESPACE),
            'page_subtitle' => $this->translator->get(CampusboardLang::UI_SUBTITLE->value, [], $locale, CampusboardProvider::VENDOR_NAMESPACE),
            'listings' => $data['listings'],
            'locale' => $locale->value,
        ]);
    }

    public function store(StoreCampusboardListingRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->storeListing($request);
        $message = $this->translator->get(CampusboardLang::FLASH_LISTING_SAVED->value, [], $locale, CampusboardProvider::VENDOR_NAMESPACE);
        $dto = new CampusboardActionResponse(CampusboardRoute::STORE->value, $message, $saved);
        $url = $this->router !== null && isset($this->router->routes()[CampusboardRoute::INDEX->value])
            ? $this->router->url(CampusboardRoute::INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::CREATED, $url, $this->session, $message);
    }
}
