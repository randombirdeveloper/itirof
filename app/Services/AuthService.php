<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\SessionInterface;
use App\Contracts\UserRepositoryInterface;
use App\Entities\User;
use App\Enums\LangKey;
use App\Enums\SecurityEvent;
use App\Enums\SessionKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Exceptions\AuthenticationException;
use App\Repositories\UserRepository;
use App\Security\CsrfGuard;
use App\Security\SessionManager;

final readonly class AuthService implements AuthServiceInterface
{
    private const array ARGON_OPTIONS = [
        'memory_cost' => 19456,
        'time_cost' => 2,
        'threads' => 1,
    ];

    private string $dummyHash;

    public function __construct(
        private UserRepositoryInterface $users = new UserRepository(),
        private SessionInterface $session = new SessionManager(),
        private CsrfGuardInterface $csrf = new CsrfGuard(),
        private AuditLoggerInterface $audit = new AuditLogger(),
    ) {
        $this->dummyHash = password_hash('dummy-timing-guard-password', PASSWORD_ARGON2ID, self::ARGON_OPTIONS);
    }

    public function hashPassword(string $plainPassword): string
    {
        return password_hash($plainPassword, PASSWORD_ARGON2ID, self::ARGON_OPTIONS);
    }

    public function attemptLogin(string $email, string $plainPassword, ?string $ipAddress = null): User
    {
        $normalizedEmail = strtolower(trim($email));
        $user = $this->users->findByEmail($normalizedEmail);

        if ($user === null) {
            password_verify($plainPassword, $this->dummyHash);
            $this->audit->record(SecurityEvent::LOGIN_FAILED, null, ['email' => $normalizedEmail], $ipAddress);

            throw new AuthenticationException(LangKey::AUTH_LOGIN_FAILED);
        }

        $storedHash = $user->passwordHash();
        if ($storedHash === '' || !password_verify($plainPassword, $storedHash)) {
            $this->audit->record(SecurityEvent::LOGIN_FAILED, $user->id(), ['email' => $normalizedEmail], $ipAddress);

            throw new AuthenticationException(LangKey::AUTH_LOGIN_FAILED);
        }

        if ($user->status() !== UserStatus::ACTIVE) {
            $this->audit->record(SecurityEvent::LOGIN_FAILED, $user->id(), ['reason' => 'inactive'], $ipAddress);

            throw new AuthenticationException(LangKey::AUTH_ACCOUNT_INACTIVE);
        }

        if (password_needs_rehash($storedHash, PASSWORD_ARGON2ID, self::ARGON_OPTIONS)) {
            $user->update([
                UserColumn::PASSWORD_HASH->value => $this->hashPassword($plainPassword),
            ]);
        }

        $this->session->regenerateId();
        $this->session->set(SessionKey::USER_ID, $user->id());
        $this->session->set(SessionKey::LOCALE, $user->locale()->value);
        $this->csrf->rotateToken();

        $this->audit->record(SecurityEvent::LOGIN_SUCCESS, $user->id(), [], $ipAddress);

        return $user;
    }

    public function logout(?string $ipAddress = null): void
    {
        $userId = $this->session->get(SessionKey::USER_ID);
        $uid = is_numeric($userId) ? (int) $userId : null;

        $this->session->destroy();
        $this->session->start();
        $this->csrf->rotateToken();

        $this->audit->record(SecurityEvent::LOGOUT, $uid, [], $ipAddress);
    }

    public function currentUser(): ?User
    {
        $userId = $this->session->get(SessionKey::USER_ID);
        if (!is_numeric($userId)) {
            return null;
        }

        $user = $this->users->findById((int) $userId);
        if ($user === null || $user->status() !== UserStatus::ACTIVE) {
            return null;
        }

        return $user;
    }
}
