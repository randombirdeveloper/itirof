<?php

declare(strict_types=1);

namespace Extensions\Auth\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\LoginRequest;
use App\DTO\Request\RegisterUserRequest;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Auth\DTO\Request\PasswordResetConfirmRequest;
use Extensions\Auth\DTO\Request\PasswordResetLinkRequest;
use Extensions\Auth\DTO\Request\VerifyEmailTokenRequest;
use Extensions\Auth\DTO\Response\AuthPortalResponse;
use Extensions\Auth\Enums\AuthLang;
use Extensions\Auth\Enums\AuthRoute;
use Extensions\Auth\Enums\AuthView;
use Extensions\Auth\Services\AuthPortalService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AuthPortalController
{
    public function __construct(
        private AuthPortalService $portal,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function showLogin(): ResponseInterface
    {
        return $this->view->renderResponse(
            AuthView::LOGIN->value,
            $this->sharedViewData($this->translator->get(AuthLang::PAGE_LOGIN_TITLE->value), AuthRoute::LOGIN_PAGE->value),
        );
    }

    public function showRegister(): ResponseInterface
    {
        return $this->view->renderResponse(
            AuthView::REGISTER->value,
            $this->sharedViewData($this->translator->get(AuthLang::PAGE_REGISTER_TITLE->value), AuthRoute::REGISTER_PAGE->value),
        );
    }

    public function showForgotPassword(): ResponseInterface
    {
        return $this->view->renderResponse(
            AuthView::FORGOT->value,
            $this->sharedViewData($this->translator->get(AuthLang::PAGE_FORGOT_TITLE->value), AuthRoute::FORGOT_PAGE->value),
        );
    }

    public function register(RegisterUserRequest $request): ResponseInterface
    {
        $payload = $this->portal->register($request);
        $dto = new AuthPortalResponse(
            action: 'auth.register',
            message: $this->translator->get(AuthLang::MSG_REGISTERED->value),
            payload: $payload,
        );

        return $this->responder->respond($dto, HttpStatus::CREATED);
    }

    public function verifyEmail(VerifyEmailTokenRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $payload = $this->portal->verifyEmail($request, $this->clientIp($httpRequest));
        $dto = new AuthPortalResponse(
            action: 'auth.verify_email',
            message: $this->translator->get(AuthLang::MSG_EMAIL_VERIFIED->value),
            payload: $payload,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function login(LoginRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $payload = $this->portal->login($request, $this->clientIp($httpRequest));
        $dto = new AuthPortalResponse(
            action: 'auth.login',
            message: $this->translator->get(AuthLang::MSG_LOGGED_IN->value),
            payload: $payload,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function logout(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $payload = $this->portal->logout($this->clientIp($httpRequest));
        $dto = new AuthPortalResponse(
            action: 'auth.logout',
            message: $this->translator->get(AuthLang::MSG_LOGGED_OUT->value),
            payload: $payload,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function requestPasswordReset(PasswordResetLinkRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $payload = $this->portal->requestPasswordReset($request, $this->clientIp($httpRequest));
        $dto = new AuthPortalResponse(
            action: 'auth.password_reset.request',
            message: $this->translator->get(AuthLang::MSG_RESET_LINK_ISSUED->value),
            payload: $payload,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function confirmPasswordReset(PasswordResetConfirmRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $payload = $this->portal->confirmPasswordReset($request, $this->clientIp($httpRequest));
        $dto = new AuthPortalResponse(
            action: 'auth.password_reset.confirm',
            message: $this->translator->get(AuthLang::MSG_PASSWORD_RESET_DONE->value),
            payload: $payload,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    private function sharedViewData(string $pageTitle, string $currentRoute = AuthRoute::LOGIN_PAGE->value): array
    {
        $activeLocale = $this->translator->locale();
        $targetLocale = $activeLocale === \App\Enums\Locale::EN ? \App\Enums\Locale::TR : \App\Enums\Locale::EN;

        return [
            'page_title' => $pageTitle,
            'current_user' => $this->portal->currentUserSummary(),
            'login_page_url' => $this->url(AuthRoute::LOGIN_PAGE->value),
            'register_page_url' => $this->url(AuthRoute::REGISTER_PAGE->value),
            'forgot_page_url' => $this->url(AuthRoute::FORGOT_PAGE->value),
            'login_action_url' => $this->url(AuthRoute::ACTION_LOGIN->value),
            'register_action_url' => $this->url(AuthRoute::ACTION_REGISTER->value),
            'logout_action_url' => $this->url(AuthRoute::ACTION_LOGOUT->value),
            'reset_link_action_url' => $this->url(AuthRoute::ACTION_PASSWORD_RESET_LINK->value),
            'reset_confirm_action_url' => $this->url(AuthRoute::ACTION_PASSWORD_RESET_CONFIRM->value),
            'verify_email_action_url' => $this->url(AuthRoute::ACTION_VERIFY_EMAIL->value),
            'switch_locale_url' => $this->url($currentRoute, [], $targetLocale),
            'switch_locale_label' => strtoupper($targetLocale->value),
        ];
    }

    private function url(string $routeName, array $params = [], ?\App\Enums\Locale $locale = null): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, $params, $locale ?? $this->translator->locale());
    }

    private function clientIp(ServerRequestInterface $request): ?string
    {
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
