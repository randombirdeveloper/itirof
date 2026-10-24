<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\UserRepositoryInterface;
use App\DTO\Request\LoginRequest;
use App\DTO\Request\RegisterUserRequest;
use App\DTO\Response\AuthStatusResponse;
use App\DTO\Response\UserResponse;
use App\Entities\User;
use App\Enums\LangKey;
use App\Enums\PermissionKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Exceptions\NotFoundException;
use App\Mappers\UserMapper;
use App\Repositories\UserRepository;

final readonly class UserService
{
    public function __construct(
        private UserRepositoryInterface $users = new UserRepository(),
        private AuthServiceInterface $auth = new AuthService(),
        private AuthorizerInterface $authorizer = new Authorizer(),
        private UserMapper $mapper = new UserMapper(),
    ) {}

    public function register(RegisterUserRequest $dto): UserResponse
    {
        $user = (new User())->fill([
            UserColumn::NAME->value => $dto->name,
            UserColumn::EMAIL->value => strtolower(trim($dto->email)),
            UserColumn::PASSWORD_HASH->value => $this->auth->hashPassword($dto->password),
            UserColumn::STATUS->value => UserStatus::PENDING,
            UserColumn::LOCALE->value => $dto->locale,
        ])->save();

        return $this->mapper->toResponse($user);
    }

    public function login(LoginRequest $dto, ?string $ipAddress = null): UserResponse
    {
        $user = $this->auth->attemptLogin($dto->email, $dto->password, $ipAddress);

        return $this->mapper->toResponse($user);
    }

    public function logout(?string $ipAddress = null): AuthStatusResponse
    {
        $this->auth->logout($ipAddress);

        return new AuthStatusResponse('ok', LangKey::AUTH_LOGOUT_DONE->value);
    }

    public function getProfile(int $actorId, int $targetUserId): UserResponse
    {
        $this->authorizer->assertOwnsOrCan($actorId, $targetUserId, PermissionKey::USER_VIEW);

        $user = $this->users->findById($targetUserId);
        if ($user === null) {
            throw new NotFoundException(LangKey::USER_NOT_FOUND);
        }

        return $this->mapper->toResponse($user);
    }
}
