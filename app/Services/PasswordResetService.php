<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\MailerInterface;
use App\Contracts\PasswordResetRepositoryInterface;
use App\Contracts\SessionInterface;
use App\Contracts\UserRepositoryInterface;
use App\DTO\MailMessage;
use App\Entities\PasswordResetToken;
use App\Enums\LangKey;
use App\Enums\PasswordResetColumn;
use App\Enums\SecurityEvent;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Exceptions\AuthenticationException;
use App\Exceptions\ValidationException;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use DateTimeImmutable;
use DateTimeZone;

final readonly class PasswordResetService
{
    public function __construct(
        private AuthServiceInterface $auth,
        private SessionInterface $session,
        private UserRepositoryInterface $users = new UserRepository(),
        private AuditLoggerInterface $audit = new AuditLogger(),
        private PasswordResetRepositoryInterface $resets = new PasswordResetRepository(),
        private ?MailerInterface $mailer = null,
    ) {}

    public function issueToken(string $email, int $ttlSeconds = 1800, ?string $ipAddress = null): ?string
    {
        $user = $this->users->findByEmail(strtolower(trim($email)));
        if ($user === null || $user->id() === null || $user->status() === UserStatus::BANNED) {
            return null;
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);
        $expiresAt = (new DateTimeImmutable('+' . max(60, $ttlSeconds) . ' seconds', new DateTimeZone('UTC')))->format(DATE_ATOM);

        $this->resets->save((new PasswordResetToken())->fill([
            PasswordResetColumn::USER_ID->value => $user->id(),
            PasswordResetColumn::TOKEN_HASH->value => $tokenHash,
            PasswordResetColumn::EXPIRES_AT->value => $expiresAt,
            PasswordResetColumn::USED_AT->value => null,
        ]));

        $this->mailer?->queue(new MailMessage($user->email(), LangKey::AUTH_PASSWORD_RESET_SENT->value, $plainToken));
        $this->audit->record(SecurityEvent::PASSWORD_RESET_REQUESTED, $user->id(), [], $ipAddress);

        return $plainToken;
    }

    public function resetPassword(string $plainToken, string $newPassword, ?string $ipAddress = null): void
    {
        if (strlen($plainToken) !== 64 || preg_match('/^[0-9a-f]{64}$/i', $plainToken) !== 1) {
            throw new AuthenticationException(LangKey::AUTH_PASSWORD_RESET_INVALID);
        }
        $pwdLen = mb_strlen($newPassword);
        if ($pwdLen < 12 || $pwdLen > 255) {
            throw new ValidationException([
                'password' => [$pwdLen < 12 ? LangKey::VALIDATION_MIN_LENGTH->value : LangKey::VALIDATION_MAX_LENGTH->value],
            ]);
        }

        $candidateHash = hash('sha256', $plainToken);
        $record = $this->resets->findByTokenHash($candidateHash);

        if (!$record instanceof PasswordResetToken) {
            throw new AuthenticationException(LangKey::AUTH_PASSWORD_RESET_INVALID);
        }

        $storedHash = $record->get(PasswordResetColumn::TOKEN_HASH);
        if (!is_string($storedHash) || !hash_equals($storedHash, $candidateHash) || $record->isUsed()) {
            throw new AuthenticationException(LangKey::AUTH_PASSWORD_RESET_INVALID);
        }

        $expiresAt = $record->get(PasswordResetColumn::EXPIRES_AT);
        $expiresStr = is_string($expiresAt) && $expiresAt !== '' ? $expiresAt : '1970-01-01T00:00:00Z';
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $expiry = new DateTimeImmutable($expiresStr, new DateTimeZone('UTC'));
        if ($now > $expiry) {
            throw new AuthenticationException(LangKey::AUTH_PASSWORD_RESET_INVALID);
        }

        $userId = $record->get(PasswordResetColumn::USER_ID);
        $user = is_numeric($userId) ? $this->users->findById((int) $userId) : null;
        if ($user === null || $user->id() === null || $user->status() === UserStatus::BANNED) {
            throw new AuthenticationException(LangKey::AUTH_PASSWORD_RESET_INVALID);
        }

        $usedTimestamp = $now->format(DATE_ATOM);
        $this->resets->save($record->fill([
            PasswordResetColumn::USED_AT->value => $usedTimestamp,
        ]));
        foreach ($this->resets->findByUserId($user->id()) as $otherToken) {
            if ($otherToken instanceof PasswordResetToken && !$otherToken->isUsed()) {
                $this->resets->save($otherToken->fill([
                    PasswordResetColumn::USED_AT->value => $usedTimestamp,
                ]));
            }
        }
        $this->users->save($user->fill([
            UserColumn::PASSWORD_HASH->value => $this->auth->hashPassword($newPassword),
        ]));

        $this->session->destroy();
        $this->audit->record(SecurityEvent::PASSWORD_RESET_COMPLETED, $user->id(), [], $ipAddress);
    }
}
