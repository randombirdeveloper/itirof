<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\RedirectGuardInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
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
        $responseDto = $this->authService->login($dto, $ip);

        if ($this->wantsHtml($request)) {
            $locale = $this->resolveLocale($request);
            $target = $this->redirectGuard->validateTarget($this->router->url(RouteName::ADMIN_DASHBOARD, [], $locale));

            return new Response(HttpStatus::FOUND->value, ['Location' => $target]);
        }

        return $this->responder->respond($responseDto, HttpStatus::OK);
    }

    public function logout(ServerRequestInterface $request): ResponseInterface
    {
        $serverParams = $request->getServerParams();
        $ip = is_string($serverParams['REMOTE_ADDR'] ?? null) ? $serverParams['REMOTE_ADDR'] : null;
        $responseDto = $this->authService->logout($ip);

        if ($this->wantsHtml($request)) {
            $locale = $this->resolveLocale($request);
            $target = $this->redirectGuard->validateTarget($this->router->url(RouteName::ADMIN_LOGIN, [], $locale));

            return new Response(HttpStatus::FOUND->value, ['Location' => $target]);
        }

        return $this->responder->respond($responseDto, HttpStatus::OK);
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
