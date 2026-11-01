<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\RedirectGuardInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\Admin\AdminForgotPasswordRequest;
use App\DTO\Request\Admin\AdminResetPasswordRequest;
use App\DTO\Request\LoginRequest;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\RouteName;
use App\Enums\ViewName;
use App\Exceptions\AuthenticationException;
use App\Http\JsonResponder;
use App\Http\Message\Response;
use App\Http\Routing\Router;
use App\I18n\Translator;
use App\Security\RedirectGuard;
use App\Security\RememberMeService;
use App\Services\Admin\AdminAuthService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AdminAuthController
{
    public function __construct(
        private AdminAuthService $authService,
        private ViewRendererInterface $view,
        private JsonResponder $responder = new JsonResponder(),
        private RouterInterface $router = new Router(),
        private RedirectGuardInterface $redirectGuard = new RedirectGuard(),
        private TranslatorInterface $translator = new Translator(),
        private RememberMeService $rememberMe = new RememberMeService(),
    ) {}

    public function showLogin(ServerRequestInterface $request): ResponseInterface
    {
        $locale = $this->resolveLocale($request);
        if ($this->authService->isAuthenticatedAdmin()) {
            $target = $this->redirectGuard->validateTarget($this->router->url(RouteName::ADMIN_DASHBOARD, [], $locale));

            return new Response(HttpStatus::FOUND->value, ['Location' => $target]);
        }

        return $this->view->renderResponse(
            ViewName::ADMIN_LOGIN,
            $this->authService->loginViewData($locale),
        );
    }

    public function login(LoginRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $serverParams = $request->getServerParams();
        $ip = is_string($serverParams['REMOTE_ADDR'] ?? null) ? $serverParams['REMOTE_ADDR'] : null;
        $ua = is_string($serverParams['HTTP_USER_AGENT'] ?? null) ? $serverParams['HTTP_USER_AGENT'] : null;
        $responseDto = $this->authService->login($dto, $ip);

        $isHttps = $request->getUri()->getScheme() === 'https'
            || strtolower(trim($request->getHeaderLine('X-Forwarded-Proto'))) === 'https';

        if ($this->wantsHtml($request)) {
            $locale = $this->resolveLocale($request);
            $queryParams = $request->getQueryParams();
            $redirectParam = is_string($queryParams['redirect'] ?? null) ? $queryParams['redirect'] : null;
            $fallback = $this->router->url(RouteName::ADMIN_DASHBOARD, [], $locale);
            $target = $redirectParam !== null && $redirectParam !== ''
                ? $this->redirectGuard->validateTarget($redirectParam)
                : $this->redirectGuard->validateTarget($fallback);

            $response = new Response(HttpStatus::FOUND->value, ['Location' => $target]);
            if ($dto->remember) {
                $token = $this->rememberMe->createToken($responseDto->id, $ip, $ua);
                $response = $response->withAddedHeader('Set-Cookie', $this->rememberMe->cookieHeader($token, $isHttps));
            }

            return $response;
        }

        $response = $this->responder->respond($responseDto, HttpStatus::OK);
        if ($dto->remember) {
            $token = $this->rememberMe->createToken($responseDto->id, $ip, $ua);
            $response = $response->withAddedHeader('Set-Cookie', $this->rememberMe->cookieHeader($token, $isHttps));
        }

        return $response;
    }

    public function logout(ServerRequestInterface $request): ResponseInterface
    {
        $cookies = $request->getCookieParams();
        $rememberCookie = $cookies[RememberMeService::COOKIE_NAME] ?? null;
        if (is_string($rememberCookie) && $rememberCookie !== '') {
            $this->rememberMe->revoke($rememberCookie);
        }

        $serverParams = $request->getServerParams();
        $ip = is_string($serverParams['REMOTE_ADDR'] ?? null) ? $serverParams['REMOTE_ADDR'] : null;
        $responseDto = $this->authService->logout($ip);
        $isHttps = $request->getUri()->getScheme() === 'https'
            || strtolower(trim($request->getHeaderLine('X-Forwarded-Proto'))) === 'https';

        if ($this->wantsHtml($request)) {
            $locale = $this->resolveLocale($request);
            $target = $this->redirectGuard->validateTarget($this->router->url(RouteName::ADMIN_LOGIN, [], $locale));

            return (new Response(HttpStatus::FOUND->value, ['Location' => $target]))
                ->withAddedHeader('Set-Cookie', $this->rememberMe->clearCookieHeader($isHttps));
        }

        return $this->responder->respond($responseDto, HttpStatus::OK)
            ->withAddedHeader('Set-Cookie', $this->rememberMe->clearCookieHeader($isHttps));
    }

    public function showForgotPassword(ServerRequestInterface $request): ResponseInterface
    {
        $locale = $this->resolveLocale($request);

        return $this->view->renderResponse(
            ViewName::ADMIN_FORGOT_PASSWORD,
            $this->authService->forgotPasswordViewData($locale),
        );
    }

    public function requestPasswordReset(AdminForgotPasswordRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $locale = $this->resolveLocale($request);
        $serverParams = $request->getServerParams();
        $ip = is_string($serverParams['REMOTE_ADDR'] ?? null) ? $serverParams['REMOTE_ADDR'] : null;

        $plainToken = $this->authService->requestPasswordReset($dto->email, $ip);
        $infoMessage = $this->translator->get(LangKey::ADMIN_FORGOT_PASSWORD_SENT);
        $devLink = null;
        if ($plainToken !== null && in_array(getenv('APP_ENV'), ['local', 'testing', 'development', false], true)) {
            $devLink = $this->router->url(RouteName::ADMIN_RESET_PASSWORD, [], $locale) . '?token=' . urlencode($plainToken);
        }

        return $this->view->renderResponse(
            ViewName::ADMIN_FORGOT_PASSWORD,
            $this->authService->forgotPasswordViewData($locale, null, $infoMessage, $devLink),
        );
    }

    public function showResetPassword(ServerRequestInterface $request): ResponseInterface
    {
        $locale = $this->resolveLocale($request);
        $queryParams = $request->getQueryParams();
        $token = is_string($queryParams['token'] ?? null) ? trim($queryParams['token']) : '';

        return $this->view->renderResponse(
            ViewName::ADMIN_RESET_PASSWORD,
            $this->authService->resetPasswordViewData($locale, $token),
        );
    }

    public function confirmPasswordReset(AdminResetPasswordRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $locale = $this->resolveLocale($request);
        $serverParams = $request->getServerParams();
        $ip = is_string($serverParams['REMOTE_ADDR'] ?? null) ? $serverParams['REMOTE_ADDR'] : null;

        $this->authService->confirmPasswordReset($dto->token, $dto->password, $dto->confirm_password, $ip);
        $loginUrl = $this->router->url(RouteName::ADMIN_LOGIN, [], $locale);
        $target = $this->redirectGuard->validateTarget($loginUrl);

        return new Response(HttpStatus::FOUND->value, ['Location' => $target]);
    }

    public function ping(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->authService->isAuthenticatedAdmin()) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        $responseDto = $this->authService->pingSession();

        return $this->responder->respond($responseDto, HttpStatus::OK);
    }

    private function resolveLocale(ServerRequestInterface $request): Locale
    {
        $routeLocale = $request->getAttribute('route_locale');
        if ($routeLocale instanceof Locale) {
            return $routeLocale;
        }
        if (is_string($routeLocale)) {
            $resolved = Locale::tryFrom($routeLocale);
            if ($resolved instanceof Locale) {
                return $resolved;
            }
        }

        return $this->translator->locale();
    }

    private function wantsHtml(ServerRequestInterface $request): bool
    {
        $accept = strtolower($request->getHeaderLine('Accept'));
        $xhr = strtolower($request->getHeaderLine('X-Requested-With'));

        return str_contains($accept, 'text/html')
            && !str_contains($accept, 'application/json')
            && $xhr !== 'xmlhttprequest';
    }
}
