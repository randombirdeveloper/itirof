<?php

declare(strict_types=1);

namespace Extensions\Auth\Services;

use App\Contracts\AuthServiceInterface;
use App\Contracts\UserRepositoryInterface;
use App\DTO\Request\LoginRequest;
use App\DTO\Request\RegisterUserRequest;
use App\Services\EmailVerificationService;
use App\Services\PasswordResetService;
use App\Services\UserService;
use Extensions\Auth\DTO\Request\PasswordResetConfirmRequest;
use Extensions\Auth\DTO\Request\PasswordResetLinkRequest;
use Extensions\Auth\DTO\Request\VerifyEmailTokenRequest;

final readonly class AuthPortalService
{
    public function __construct(
        private UserService $users,
        private AuthServiceInterface $auth,
        private PasswordResetService $passwordResets,
        private EmailVerificationService $emailVerification,
        private UserRepositoryInterface $userRepository,
    ) {}

    public function register(RegisterUserRequest $dto): array
    {
        $response = $this->users->register($dto);
        $entity = $this->userRepository->findById($response->id);
        $verificationToken = $entity !== null ? $this->emailVerification->generateToken($entity) : '';

        return [
            'user' => $response->toArray(),
            'verification_token' => $verificationToken,
        ];
    }

    public function verifyEmail(VerifyEmailTokenRequest $dto, ?string $ipAddress = null): array
    {
        $user = $this->emailVerification->verifyToken($dto->token, $ipAddress);

        return [
            'user_id' => $user->id() ?? 0,
            'email' => $user->email(),
            'status' => $user->status()->value,
        ];
    }

    public function login(LoginRequest $dto, ?string $ipAddress = null): array
    {
        $response = $this->users->login($dto, $ipAddress);

        return [
            'user' => $response->toArray(),
        ];
    }

    public function logout(?string $ipAddress = null): array
    {
        $status = $this->users->logout($ipAddress);

        return $status->toArray();
    }

    public function requestPasswordReset(PasswordResetLinkRequest $dto, ?string $ipAddress = null): array
    {
        $token = $this->passwordResets->issueToken($dto->email, 1800, $ipAddress);

        return [
            'issued' => $token !== null,
            'reset_token' => $token ?? '',
        ];
    }

    public function confirmPasswordReset(PasswordResetConfirmRequest $dto, ?string $ipAddress = null): array
    {
        $this->passwordResets->resetPassword($dto->token, $dto->password, $ipAddress);

        return [
            'reset' => true,
        ];
    }

    public function currentUserSummary(): ?array
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->id() ?? 0,
            'name' => $user->name(),
            'email' => $user->email(),
            'status' => $user->status()->value,
        ];
    }
}
