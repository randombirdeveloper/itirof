<?php

declare(strict_types=1);

namespace App\Controllers;

use App\DTO\Request\LoginRequest;
use App\DTO\Request\RegisterUserRequest;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use App\Services\UserService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AuthController
{
    public function __construct(
        private UserService $userService = new UserService(),
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function register(RegisterUserRequest $request): ResponseInterface
    {
        $dto = $this->userService->register($request);

        return $this->responder->respond($dto, HttpStatus::CREATED);
    }

    public function login(LoginRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $server = $httpRequest->getServerParams();
        $ip = isset($server['REMOTE_ADDR']) && is_string($server['REMOTE_ADDR']) ? $server['REMOTE_ADDR'] : null;
        $dto = $this->userService->login($request, $ip);

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function logout(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $server = $httpRequest->getServerParams();
        $ip = isset($server['REMOTE_ADDR']) && is_string($server['REMOTE_ADDR']) ? $server['REMOTE_ADDR'] : null;
        $dto = $this->userService->logout($ip);

        return $this->responder->respond($dto, HttpStatus::OK);
    }
}
