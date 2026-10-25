<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\ConfigRepository;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\UserRepositoryInterface;
use App\Entities\User;
use App\Enums\ConfigKey;
use App\Enums\LangKey;
use App\Enums\SecurityEvent;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Exceptions\AuthenticationException;
use App\Repositories\UserRepository;
use DateTimeImmutable;
use DateTimeZone;

final readonly class EmailVerificationService
{
    public function __construct(
        private UserRepositoryInterface $users = new UserRepository(),
        private ConfigInterface $config = new ConfigRepository(),
        private AuditLoggerInterface $audit = new AuditLogger(),
    ) {}

    public function generateToken(User $user, int $ttlSeconds = 3600): string
    {
        $userId = $user->id() ?? 0;
        $expiresAt = time() + $ttlSeconds;
        $payload = $userId . '|' . $user->email() . '|' . $expiresAt;
        $signature = hash_hmac('sha256', $payload, $this->signingKey());

        return base64_encode($payload . '|' . $signature);
    }

    public function verifyToken(string $token, ?string $ipAddress = null): User
    {
        $decoded = base64_decode($token, true);
        if (!is_string($decoded)) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        $parts = explode('|', $decoded);
        if (count($parts) !== 4) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        [$userIdStr, $email, $expiresStr, $signature] = $parts;
        if (!is_numeric($userIdStr) || !is_numeric($expiresStr) || time() > (int) $expiresStr) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        $payload = $userIdStr . '|' . $email . '|' . $expiresStr;
        $expected = hash_hmac('sha256', $payload, $this->signingKey());
        if (!hash_equals($expected, $signature)) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        $user = $this->users->findById((int) $userIdStr);
        if ($user === null || $user->email() !== $email) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);
        $this->users->save($user->fill([
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::EMAIL_VERIFIED_AT->value => $now,
        ]));

        $this->audit->record(SecurityEvent::EMAIL_VERIFIED, $user->id(), [], $ipAddress);

        return $user;
    }

    private function signingKey(): string
    {
        return $this->config->getString(ConfigKey::APP_KEY, 'default-signing-key');
    }
}
