<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\DTO\Request\LoginRequest;
use App\DTO\Request\RegisterUserRequest;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Http\JsonResponder;
use App\Http\Routing\Router;
use App\Services\UserService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AuthController
{
    public function __construct(
        private UserService $userService,
        private JsonResponder $responder = new JsonResponder(),
        private RouterInterface $router = new Router(),
        private ?SessionInterface $session = null,
    ) {}

    public function register(RegisterUserRequest $request, ?ServerRequestInterface $httpRequest = null): ResponseInterface
    {
        $dto = $this->userService->register($request);
        $home = $this->router->url(RouteName::HOME);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::CREATED, $home, $this->session);
    }

    public function login(LoginRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->userService->login($request, $this->clientIp($httpRequest));
        $home = $this->router->url(RouteName::HOME);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $home, $this->session);
    }

    public function logout(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->userService->logout($this->clientIp($httpRequest));
        $home = $this->router->url(RouteName::HOME);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $home, $this->session);
    }

    private function clientIp(ServerRequestInterface $request): ?string
    {
        $attr = $request->getAttribute('client_ip');
        if (is_string($attr) && $attr !== '') {
            return $attr;
        }
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
