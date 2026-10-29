<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\TwoFactor\DTO\Request\ResetUserTwoFactorRequest;
use Extensions\TwoFactor\DTO\Request\UpdateTwoFactorSettingsRequest;
use Extensions\TwoFactor\DTO\Response\TwoFactorActionResponse;
use Extensions\TwoFactor\Enums\TwoFactorLang;
use Extensions\TwoFactor\Enums\TwoFactorRoute;
use Extensions\TwoFactor\Services\TwoFactorService;
use Extensions\TwoFactor\TwoFactorProvider;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class TwoFactorAdminController
{
    public const string ADMIN_VIEW = 'admin/twofactor-admin.twig';

    public function __construct(
        private TwoFactorService $twoFactor,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $summary = $this->twoFactor->adminSummary();

        return $this->view->renderResponse(self::ADMIN_VIEW, [
            'page_name' => TwoFactorRoute::ADMIN_INDEX->value,
            'page_title' => $this->translator->get(TwoFactorLang::ADMIN_TITLE->value, [], $locale, TwoFactorProvider::VENDOR_NAMESPACE),
            'page_subtitle' => $this->translator->get(TwoFactorLang::ADMIN_SUBTITLE->value, [], $locale, TwoFactorProvider::VENDOR_NAMESPACE),
            'page_icon' => TwoFactorRoute::ADMIN_INDEX->icon(),
            'enrolled_users' => $summary['enrolled_users'],
            'enrolled_count' => $summary['enrolled_count'],
            'settings' => $summary['settings'],
            'locale' => $locale->value,
        ]);
    }

    public function saveSettings(UpdateTwoFactorSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $actorId = $this->actorId($httpRequest);
        $locale = $this->translator->locale();
        $settings = $this->twoFactor->saveSettings($actorId, $request);
        $message = $this->translator->get(TwoFactorLang::FLASH_SETTINGS_SAVED->value, [], $locale, TwoFactorProvider::VENDOR_NAMESPACE);
        $dto = new TwoFactorActionResponse(TwoFactorRoute::ADMIN_SETTINGS->value, $message, ['settings' => $settings]);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(TwoFactorRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function resetUser(ResetUserTwoFactorRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $actorId = $this->actorId($httpRequest);
        $locale = $this->translator->locale();
        $this->twoFactor->adminResetUser($actorId, $request);
        $message = $this->translator->get(TwoFactorLang::FLASH_USER_RESET->value, [], $locale, TwoFactorProvider::VENDOR_NAMESPACE);
        $dto = new TwoFactorActionResponse(TwoFactorRoute::ADMIN_RESET_USER->value, $message);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(TwoFactorRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    private function actorId(ServerRequestInterface $request): ?int
    {
        $id = $request->getAttribute('user_id') ?? $request->getAttribute('auth_user_id');

        return is_int($id) && $id > 0 ? $id : null;
    }

    private function url(string $routeName): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, [], $this->translator->locale());
    }
}
