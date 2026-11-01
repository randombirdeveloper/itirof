<?php

declare(strict_types=1);

namespace Extensions\Gamification\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Gamification\DTO\Request\DeleteGamificationBadgeRequest;
use Extensions\Gamification\DTO\Request\StoreGamificationBadgeRequest;
use Extensions\Gamification\DTO\Request\UpdateGamificationBadgeRequest;
use Extensions\Gamification\DTO\Request\UpdateGamificationProfileRequest;
use Extensions\Gamification\DTO\Response\GamificationActionResponse;
use Extensions\Gamification\Enums\GamificationLang;
use Extensions\Gamification\Enums\GamificationRoute;
use Extensions\Gamification\GamificationProvider;
use Extensions\Gamification\Services\GamificationService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class GamificationAdminController
{
    public const string ADMIN_VIEW = 'admin/gamification-admin.twig';

    public function __construct(
        private GamificationService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->service->getLeaderboardData();

        return $this->view->renderResponse(self::ADMIN_VIEW, [
            'page_name' => GamificationRoute::ADMIN_INDEX->value,
            'page_title' => $this->translator->get(GamificationLang::ADMIN_TITLE->value, [], $locale, GamificationProvider::VENDOR_NAMESPACE),
            'page_subtitle' => $this->translator->get(GamificationLang::ADMIN_SUBTITLE->value, [], $locale, GamificationProvider::VENDOR_NAMESPACE),
            'page_icon' => GamificationRoute::ADMIN_INDEX->icon(),
            'badges' => $data['badges'],
            'profiles' => $data['profiles'],
            'locale' => $locale->value,
        ]);
    }

    public function storeBadge(StoreGamificationBadgeRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->storeBadge($request);
        $message = $this->translator->get(GamificationLang::FLASH_BADGE_SAVED->value, [], $locale, GamificationProvider::VENDOR_NAMESPACE);
        $dto = new GamificationActionResponse(GamificationRoute::ADMIN_STORE_BADGE->value, $message, $saved);
        $url = $this->router !== null && isset($this->router->routes()[GamificationRoute::ADMIN_INDEX->value])
            ? $this->router->url(GamificationRoute::ADMIN_INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::CREATED, $url, $this->session, $message);
    }

    public function updateBadge(UpdateGamificationBadgeRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->updateBadge($request);
        $message = $this->translator->get(GamificationLang::FLASH_BADGE_SAVED->value, [], $locale, GamificationProvider::VENDOR_NAMESPACE);
        $dto = new GamificationActionResponse(GamificationRoute::ADMIN_UPDATE_BADGE->value, $message, $saved);
        $url = $this->router !== null && isset($this->router->routes()[GamificationRoute::ADMIN_INDEX->value])
            ? $this->router->url(GamificationRoute::ADMIN_INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $url, $this->session, $message);
    }

    public function deleteBadge(DeleteGamificationBadgeRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $this->service->deleteBadge($request);
        $message = $this->translator->get(GamificationLang::FLASH_BADGE_DELETED->value, [], $locale, GamificationProvider::VENDOR_NAMESPACE);
        $dto = new GamificationActionResponse(GamificationRoute::ADMIN_DELETE_BADGE->value, $message, ['id' => $request->badge_id]);
        $url = $this->router !== null && isset($this->router->routes()[GamificationRoute::ADMIN_INDEX->value])
            ? $this->router->url(GamificationRoute::ADMIN_INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $url, $this->session, $message);
    }

    public function updateProfile(UpdateGamificationProfileRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->updateProfile($request);
        $message = $this->translator->get(GamificationLang::FLASH_PROFILE_SAVED->value, [], $locale, GamificationProvider::VENDOR_NAMESPACE);
        $dto = new GamificationActionResponse(GamificationRoute::ADMIN_UPDATE_PROFILE->value, $message, $saved);
        $url = $this->router !== null && isset($this->router->routes()[GamificationRoute::ADMIN_INDEX->value])
            ? $this->router->url(GamificationRoute::ADMIN_INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $url, $this->session, $message);
    }
}
