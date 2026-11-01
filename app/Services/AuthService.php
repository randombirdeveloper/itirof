<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\SessionInterface;
use App\Contracts\UserRepositoryInterface;
use App\Entities\User;
use App\Enums\HookName;
use App\Enums\LangKey;
use App\Enums\SecurityEvent;
use App\Enums\SessionKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Exceptions\AuthenticationException;
use App\Repositories\UserRepository;
use App\Security\RememberMeService;

final readonly class AuthService implements AuthServiceInterface
{
    private const array ARGON_OPTIONS = [
        'memory_cost' => 19456,
        'time_cost' => 2,
        'threads' => 1,
    ];

    private const string DUMMY_HASH = '$argon2id$v=19$m=19456,t=2,p=1$NE16eXU3SzVkQlJpYVU2Ng$ZyO20n7w5vpzb0UclRDcpli7d6oLiKJmGCJjuE55/4o';

    public function __construct(
        private SessionInterface $session,
        private CsrfGuardInterface $csrf,
        private UserRepositoryInterface $users = new UserRepository(),
        private AuditLoggerInterface $audit = new AuditLogger(),
        private ?HookDispatcherInterface $hooks = null,
        private RememberMeService $rememberMe = new RememberMeService(),
    ) {}

    public function hashPassword(string $plainPassword): string
    {
        return password_hash($plainPassword, PASSWORD_ARGON2ID, self::ARGON_OPTIONS);
    }

    public function attemptLogin(string $email, string $plainPassword, ?string $ipAddress = null): User
    {
        $normalizedEmail = strtolower(trim($email));
        $user = $this->users->findByEmail($normalizedEmail);

        if ($user === null) {
            password_verify($plainPassword, self::DUMMY_HASH);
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
            $this->users->save($user->fill([
                UserColumn::PASSWORD_HASH->value => $this->hashPassword($plainPassword),
            ]));
        }

        $challengeRequired = $this->hooks !== null
            && $this->hooks->filter(HookName::AUTH_CHALLENGE, false, [
                'user_id' => $user->id(),
                'email' => $normalizedEmail,
                'ip' => $ipAddress,
            ]) === true;

        $this->session->regenerateId();
        if ($challengeRequired) {
            $this->session->set(SessionKey::AUTH_PENDING_USER, $user->id());
            $this->session->set(SessionKey::LOCALE, $user->locale()->value);
            $this->csrf->rotateToken();

            return $user;
        }

        $this->session->remove(SessionKey::AUTH_PENDING_USER);
        $this->session->set(SessionKey::USER_ID, $user->id());
        $this->session->set(SessionKey::LOCALE, $user->locale()->value);
        $this->session->set('pwd_hash', hash('sha256', $user->passwordHash()));
        $this->csrf->rotateToken();

        $this->audit->record(SecurityEvent::LOGIN_SUCCESS, $user->id(), [], $ipAddress);

        return $user;
    }

    public function logout(?string $ipAddress = null): void
    {
        $userId = $this->session->get(SessionKey::USER_ID);
        $uid = is_numeric($userId) ? (int) $userId : null;
        if ($uid !== null) {
            $this->rememberMe->revokeAllForUser($uid);
        }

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
            $this->session->destroy();

            return null;
        }

        $sessionPwdHash = $this->session->get('pwd_hash');
        if (
            is_string($sessionPwdHash)
            && $sessionPwdHash !== ''
            && !hash_equals($sessionPwdHash, hash('sha256', $user->passwordHash()))
        ) {
            $this->session->destroy();

            return null;
        }

        return $user;
    }
}
