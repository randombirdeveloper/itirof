<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\SessionInterface;
use App\Contracts\UserRepositoryInterface;
use App\Entities\PasswordResetToken;
use App\Enums\LangKey;
use App\Enums\PivotColumn;
use App\Enums\SecurityEvent;
use App\Enums\UserColumn;
use App\Exceptions\AuthenticationException;
use App\Repositories\UserRepository;
use App\Security\SessionManager;
use DateTimeImmutable;
use DateTimeZone;

final readonly class PasswordResetService
{
    public function __construct(
        private UserRepositoryInterface $users = new UserRepository(),
        private AuthServiceInterface $auth = new AuthService(),
        private SessionInterface $session = new SessionManager(),
        private AuditLoggerInterface $audit = new AuditLogger(),
    ) {}

    public function issueToken(string $email, int $ttlSeconds = 1800, ?string $ipAddress = null): ?string
    {
        $user = $this->users->findByEmail(strtolower(trim($email)));
        if ($user === null || $user->id() === null) {
            return null;
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);
        $expiresAt = (new DateTimeImmutable('+' . $ttlSeconds . ' seconds', new DateTimeZone('UTC')))->format(DATE_ATOM);

        (new PasswordResetToken())->fill([
            PivotColumn::USER_ID->value => $user->id(),
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'used_at' => null,
        ])->save();

        $this->audit->record(SecurityEvent::PASSWORD_RESET_REQUESTED, $user->id(), [], $ipAddress);

        return $plainToken;
    }

    public function resetPassword(string $plainToken, string $newPassword, ?string $ipAddress = null): void
    {
        if (strlen($plainToken) !== 64) {
            throw new AuthenticationException(LangKey::AUTH_PASSWORD_RESET_INVALID);
        }

        $candidateHash = hash('sha256', $plainToken);
        $records = PasswordResetToken::findBy('token_hash', $candidateHash);
        $record = $records->first();

        if (!$record instanceof PasswordResetToken) {
            throw new AuthenticationException(LangKey::AUTH_PASSWORD_RESET_INVALID);
        }

        $storedHash = $record->get('token_hash');
        if (!is_string($storedHash) || !hash_equals($storedHash, $candidateHash) || $record->isUsed()) {
            throw new AuthenticationException(LangKey::AUTH_PASSWORD_RESET_INVALID);
        }

        $expiresAt = $record->get('expires_at');
        $expiresStr = is_string($expiresAt) && $expiresAt !== '' ? $expiresAt : '1970-01-01T00:00:00Z';
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $expiry = new DateTimeImmutable($expiresStr, new DateTimeZone('UTC'));
        if ($now > $expiry) {
            throw new AuthenticationException(LangKey::AUTH_PASSWORD_RESET_INVALID);
        }

        $userId = $record->get(PivotColumn::USER_ID);
        $user = is_numeric($userId) ? $this->users->findById((int) $userId) : null;
        if ($user === null) {
            throw new AuthenticationException(LangKey::AUTH_PASSWORD_RESET_INVALID);
        }

        $record->update(['used_at' => $now->format(DATE_ATOM)]);
        $user->update([
            UserColumn::PASSWORD_HASH->value => $this->auth->hashPassword($newPassword),
        ]);

        $this->session->destroy();
        $this->audit->record(SecurityEvent::PASSWORD_RESET_COMPLETED, $user->id(), [], $ipAddress);
    }
}
