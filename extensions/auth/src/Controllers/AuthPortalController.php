<?php

declare(strict_types=1);

namespace Extensions\Auth\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\LoginRequest;
use App\DTO\Request\RegisterUserRequest;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\RouteName;
use App\Http\JsonResponder;
use App\Security\RememberMeService;
use Extensions\Auth\DTO\Request\PasswordResetConfirmRequest;
use Extensions\Auth\DTO\Request\PasswordResetLinkRequest;
use Extensions\Auth\DTO\Request\UpdateAuthSettingsRequest;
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
        private ?SessionInterface $session = null,
        private RememberMeService $rememberMe = new RememberMeService(),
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

    public function showForgotPassword(?ServerRequestInterface $httpRequest = null): ResponseInterface
    {
        $token = is_string($httpRequest?->getQueryParams()['token'] ?? null) ? trim($httpRequest->getQueryParams()['token']) : '';
        $data = $this->sharedViewData($this->translator->get(AuthLang::PAGE_FORGOT_TITLE->value), AuthRoute::FORGOT_PAGE->value);
        $data['token'] = $token;

        return $this->view->renderResponse(AuthView::FORGOT->value, $data);
    }

    public function adminIndex(): ResponseInterface
    {
        return $this->view->renderResponse(
            AuthView::ADMIN->value,
            [
                'page_name' => AuthRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(AuthLang::ADMIN_TITLE->value),
                'page_subtitle' => $this->translator->get(AuthLang::ADMIN_SUBTITLE->value),
                'page_icon' => AuthRoute::ADMIN_INDEX->icon(),
                'settings' => $this->portal->getSettings(),
                'auth_settings_url' => $this->url(AuthRoute::ADMIN_SETTINGS->value),
            ],
        );
    }

    public function updateSettings(UpdateAuthSettingsRequest $request, ?ServerRequestInterface $httpRequest = null): ResponseInterface
    {
        $actorId = is_int($httpRequest?->getAttribute('auth_user_id')) ? $httpRequest->getAttribute('auth_user_id') : null;
        $ip = $httpRequest !== null ? $this->clientIp($httpRequest) : null;
        $payload = $this->portal->updateSettings($request, $actorId, $ip);
        $message = $this->translator->get(AuthLang::MSG_SETTINGS_SAVED->value);
        $dto = new AuthPortalResponse(
            action: 'auth.settings.update',
            message: $message,
            payload: $payload,
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(AuthRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function register(RegisterUserRequest $request, ?ServerRequestInterface $httpRequest = null): ResponseInterface
    {
        $payload = $this->portal->register($request);
        $message = $this->translator->get(AuthLang::MSG_REGISTERED->value);
        $dto = new AuthPortalResponse(
            action: 'auth.register',
            message: $message,
            payload: $payload,
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::CREATED,
            $this->url(AuthRoute::LOGIN_PAGE->value),
            $this->session,
            $message,
        );
    }

    public function verifyEmail(VerifyEmailTokenRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $payload = $this->portal->verifyEmail($request, $this->clientIp($httpRequest));
        $message = $this->translator->get(AuthLang::MSG_EMAIL_VERIFIED->value);
        $dto = new AuthPortalResponse(
            action: 'auth.verify_email',
            message: $message,
            payload: $payload,
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(AuthRoute::LOGIN_PAGE->value),
            $this->session,
            $message,
        );
    }

    public function login(LoginRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $payload = $this->portal->login($request, $this->clientIp($httpRequest));
        $message = $this->translator->get(AuthLang::MSG_LOGGED_IN->value);
        $dto = new AuthPortalResponse(action: 'auth.login', message: $message, payload: $payload);
        $homeUrl = $this->url(RouteName::HOME->value);
        $target = $homeUrl !== '' ? $homeUrl : $this->url(AuthRoute::LOGIN_PAGE->value);

        $response = $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session, $message);
        $userPayload = is_array($payload['user'] ?? null) ? $payload['user'] : [];
        $userId = $userPayload['id'] ?? ($payload['id'] ?? null);
        if ($request->remember && is_numeric($userId)) {
            $server = $httpRequest->getServerParams();
            $ua = is_string($server['HTTP_USER_AGENT'] ?? null) ? $server['HTTP_USER_AGENT'] : null;
            $token = $this->rememberMe->createToken((int) $userId, $this->clientIp($httpRequest), $ua);
            $isHttps = $httpRequest->getUri()->getScheme() === 'https'
                || strtolower(trim($httpRequest->getHeaderLine('X-Forwarded-Proto'))) === 'https';
            $response = $response->withAddedHeader('Set-Cookie', $this->rememberMe->cookieHeader($token, $isHttps));
        }

        return $response;
    }

    public function logout(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $cookies = $httpRequest->getCookieParams();
        $rememberCookie = $cookies[RememberMeService::COOKIE_NAME] ?? null;
        if (is_string($rememberCookie) && $rememberCookie !== '') {
            $this->rememberMe->revoke($rememberCookie);
        }

        $payload = $this->portal->logout($this->clientIp($httpRequest));
        $message = $this->translator->get(AuthLang::MSG_LOGGED_OUT->value);
        $dto = new AuthPortalResponse(action: 'auth.logout', message: $message, payload: $payload);
        $response = $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $this->url(AuthRoute::LOGIN_PAGE->value), $this->session, $message);

        $isHttps = $httpRequest->getUri()->getScheme() === 'https'
            || strtolower(trim($httpRequest->getHeaderLine('X-Forwarded-Proto'))) === 'https';

        return $response->withAddedHeader('Set-Cookie', $this->rememberMe->clearCookieHeader($isHttps));
    }

    public function requestPasswordReset(PasswordResetLinkRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $payload = $this->portal->requestPasswordReset($request, $this->clientIp($httpRequest));
        $message = $this->translator->get(AuthLang::MSG_RESET_LINK_ISSUED->value);
        $dto = new AuthPortalResponse(
            action: 'auth.password_reset.request',
            message: $message,
            payload: $payload,
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(AuthRoute::FORGOT_PAGE->value),
            $this->session,
            $message,
        );
    }

    public function confirmPasswordReset(PasswordResetConfirmRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $payload = $this->portal->confirmPasswordReset($request, $this->clientIp($httpRequest));
        $message = $this->translator->get(AuthLang::MSG_PASSWORD_RESET_DONE->value);
        $dto = new AuthPortalResponse(
            action: 'auth.password_reset.confirm',
            message: $message,
            payload: $payload,
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(AuthRoute::LOGIN_PAGE->value),
            $this->session,
            $message,
        );
    }

    private function sharedViewData(string $pageTitle, string $currentRoute = AuthRoute::LOGIN_PAGE->value): array
    {
        $activeLocale = $this->translator->locale();
        $targetLocale = $activeLocale === Locale::EN ? Locale::TR : Locale::EN;
        $settings = $this->portal->getSettings();

        return [
            'page_title' => $pageTitle,
            'current_user' => $this->portal->currentUserSummary(),
            'allow_registration' => $settings['allow_registration'] ?? true,
            'allow_login' => $settings['allow_login'] ?? true,
            'allow_password_reset' => $settings['allow_password_reset'] ?? true,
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

    private function url(string $routeName, array $params = [], ?Locale $locale = null): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, $params, $locale ?? $this->translator->locale());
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
