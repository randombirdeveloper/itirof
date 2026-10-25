<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\UserRepositoryInterface;
use App\DTO\Request\LoginRequest;
use App\DTO\Request\RegisterUserRequest;
use App\DTO\Response\AuthStatusResponse;
use App\DTO\Response\UserResponse;
use App\Entities\User;
use App\Enums\ConfigKey;
use App\Enums\HookName;
use App\Enums\LangKey;
use App\Enums\PermissionKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Exceptions\AuthorizationException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Mappers\UserMapper;
use App\Repositories\UserRepository;

final readonly class UserService
{
    public function __construct(
        private AuthServiceInterface $auth,
        private AuthorizerInterface $authorizer,
        private UserRepositoryInterface $users = new UserRepository(),
        private UserMapper $mapper = new UserMapper(),
        private ?ConfigInterface $config = null,
        private ?HookDispatcherInterface $hooks = null,
    ) {}

    public function register(RegisterUserRequest $dto): UserResponse
    {
        $allowed = $this->config?->getBool(ConfigKey::AUTH_ALLOW_REGISTRATION, true) ?? true;
        if ($this->hooks !== null) {
            $allowed = $this->hooks->filter(HookName::AUTH_BEFORE_REGISTER, $allowed, ['email' => $dto->email]) !== false;
        }
        if (!$allowed) {
            throw new AuthorizationException(LangKey::AUTH_REGISTRATION_DISABLED);
        }

        $normalizedEmail = strtolower(trim($dto->email));
        if ($this->users->existsByEmail($normalizedEmail)) {
            throw new ValidationException(['email' => [LangKey::ERROR_VALIDATION->value]]);
        }

        $user = $this->users->save((new User())->fill([
            UserColumn::NAME->value => $dto->name,
            UserColumn::EMAIL->value => $normalizedEmail,
            UserColumn::PASSWORD_HASH->value => $this->auth->hashPassword($dto->password),
            UserColumn::STATUS->value => UserStatus::PENDING,
            UserColumn::LOCALE->value => $dto->locale,
        ]));

        return $this->mapper->toResponse($user);
    }

    public function login(LoginRequest $dto, ?string $ipAddress = null): UserResponse
    {
        $allowed = $this->config?->getBool(ConfigKey::AUTH_ALLOW_LOGIN, true) ?? true;
        if ($this->hooks !== null) {
            $allowed = $this->hooks->filter(HookName::AUTH_BEFORE_LOGIN, $allowed, ['email' => $dto->email, 'ip' => $ipAddress]) !== false;
        }
        if (!$allowed) {
            throw new AuthorizationException(LangKey::AUTH_LOGIN_DISABLED);
        }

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
