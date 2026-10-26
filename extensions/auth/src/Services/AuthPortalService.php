<?php

declare(strict_types=1);

namespace Extensions\Auth\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\UserRepositoryInterface;
use App\DTO\Request\LoginRequest;
use App\DTO\Request\RegisterUserRequest;
use App\Enums\ConfigKey;
use App\Enums\LangKey;
use App\Enums\SecurityEvent;
use App\Exceptions\AuthorizationException;
use App\Services\EmailVerificationService;
use App\Services\PasswordResetService;
use App\Services\UserService;
use Extensions\Auth\DTO\Request\PasswordResetConfirmRequest;
use Extensions\Auth\DTO\Request\PasswordResetLinkRequest;
use Extensions\Auth\DTO\Request\UpdateAuthSettingsRequest;
use Extensions\Auth\DTO\Request\VerifyEmailTokenRequest;
use Extensions\Auth\Repositories\AuthSettingRepository;
use Throwable;

final readonly class AuthPortalService
{
    public function __construct(
        private UserService $users,
        private AuthServiceInterface $auth,
        private PasswordResetService $passwordResets,
        private EmailVerificationService $emailVerification,
        private UserRepositoryInterface $userRepository,
        private AuthSettingRepository $settings = new AuthSettingRepository(),
        private ?ConfigInterface $config = null,
        private ?ErrorHandlerInterface $errorHandler = null,
        private ?AuditLoggerInterface $audit = null,
    ) {}

    public function getSettings(): array
    {
        $map = [];
        try {
            $map = $this->settings->getMap();
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);
        }

        $defaultReg = $this->config?->getBool(ConfigKey::AUTH_ALLOW_REGISTRATION, true) ?? true;
        $defaultLogin = $this->config?->getBool(ConfigKey::AUTH_ALLOW_LOGIN, true) ?? true;

        $allowReg = isset($map['allow_registration'])
            ? $map['allow_registration'] === '1'
            : $defaultReg;
        $allowLogin = isset($map['allow_login'])
            ? $map['allow_login'] === '1'
            : $defaultLogin;
        $allowReset = isset($map['allow_password_reset'])
            ? $map['allow_password_reset'] === '1'
            : true;

        return [
            'allow_registration' => $allowReg,
            'allow_login' => $allowLogin,
            'allow_password_reset' => $allowReset,
        ];
    }

    public function isRegistrationAllowed(): bool
    {
        return (bool) ($this->getSettings()['allow_registration'] ?? true);
    }

    public function isLoginAllowed(): bool
    {
        return (bool) ($this->getSettings()['allow_login'] ?? true);
    }

    public function isPasswordResetAllowed(): bool
    {
        return (bool) ($this->getSettings()['allow_password_reset'] ?? true);
    }

    public function updateSettings(UpdateAuthSettingsRequest $request, ?int $actorId = null, ?string $ipAddress = null): array
    {
        $allowReg = $request->allow_registration === 1;
        $allowLogin = $request->allow_login === 1;
        $allowReset = $request->allow_password_reset === 1;

        $this->settings->upsert('allow_registration', $allowReg ? '1' : '0');
        $this->settings->upsert('allow_login', $allowLogin ? '1' : '0');
        $this->settings->upsert('allow_password_reset', $allowReset ? '1' : '0');

        $this->config?->set(ConfigKey::AUTH_ALLOW_REGISTRATION, $allowReg);
        $this->config?->set(ConfigKey::AUTH_ALLOW_LOGIN, $allowLogin);

        $result = [
            'allow_registration' => $allowReg,
            'allow_login' => $allowLogin,
            'allow_password_reset' => $allowReset,
        ];
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $actorId, [
            'action' => 'auth.settings.update',
            'settings' => $result,
        ], $ipAddress);

        return $result;
    }

    public function register(RegisterUserRequest $dto): array
    {
        $response = $this->users->register($dto);
        $entity = $this->userRepository->findById($response->id);
        $token = null;
        if ($entity !== null) {
            $token = $this->emailVerification->generateToken($entity);
        }

        return [
            'user' => $response->toArray(),
            'verification_token_issued' => $token !== null,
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
        if (!$this->isPasswordResetAllowed()) {
            throw new AuthorizationException(LangKey::AUTH_LOGIN_DISABLED);
        }
        $this->passwordResets->issueToken($dto->email, 1800, $ipAddress);

        return [
            'accepted' => true,
        ];
    }

    public function confirmPasswordReset(PasswordResetConfirmRequest $dto, ?string $ipAddress = null): array
    {
        if (!$this->isPasswordResetAllowed()) {
            throw new AuthorizationException(LangKey::AUTH_LOGIN_DISABLED);
        }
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
