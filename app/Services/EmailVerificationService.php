<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\ConfigRepository;
use App\Config\EnvironmentLoader;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\MailerInterface;
use App\Contracts\UserRepositoryInterface;
use App\DTO\MailMessage;
use App\Entities\User;
use App\Enums\ConfigKey;
use App\Enums\LangKey;
use App\Enums\SecurityEvent;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Exceptions\AuthenticationException;
use App\Exceptions\ConfigException;
use App\Repositories\UserRepository;
use DateTimeImmutable;
use DateTimeZone;

final readonly class EmailVerificationService
{
    public function __construct(
        private UserRepositoryInterface $users = new UserRepository(),
        private ConfigInterface $config = new ConfigRepository(),
        private AuditLoggerInterface $audit = new AuditLogger(),
        private ?MailerInterface $mailer = null,
    ) {}

    public function generateToken(User $user, int $ttlSeconds = 3600): string
    {
        $userId = $user->id() ?? 0;
        $expiresAt = time() + max(1, $ttlSeconds);
        $payload = (string) json_encode([
            'uid' => $userId,
            'email' => $user->email(),
            'status' => $user->status()->value,
            'exp' => $expiresAt,
        ], JSON_UNESCAPED_SLASHES);
        $signature = hash_hmac('sha256', $payload, $this->signingKey());
        $token = base64_encode($payload . '.' . $signature);
        $this->mailer?->queue(new MailMessage($user->email(), LangKey::AUTH_EMAIL_VERIFIED->value, $token));

        return $token;
    }

    public function verifyToken(string $token, ?string $ipAddress = null): User
    {
        $decoded = base64_decode($token, true);
        if (!is_string($decoded)) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        $sepPos = strrpos($decoded, '.');
        if ($sepPos === false) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        $payload = substr($decoded, 0, $sepPos);
        $signature = substr($decoded, $sepPos + 1);
        $expected = hash_hmac('sha256', $payload, $this->signingKey());
        if (!hash_equals($expected, $signature)) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        $data = json_decode($payload, true, 8);
        if (
            !is_array($data)
            || !is_int($data['uid'] ?? null)
            || !is_string($data['email'] ?? null)
            || !is_int($data['exp'] ?? null)
            || time() > $data['exp']
        ) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        $user = $this->users->findById($data['uid']);
        if (
            $user === null
            || $user->email() !== $data['email']
            || $user->status() !== UserStatus::PENDING
            || $user->get(UserColumn::EMAIL_VERIFIED_AT) !== null
        ) {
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
        $key = trim($this->config->getString(ConfigKey::APP_KEY, ''));
        if ($key === '' || $key === 'default-signing-key' || $key === EnvironmentLoader::DEFAULT_APP_KEY || strlen($key) < 16) {
            throw new ConfigException(LangKey::ERROR_CONFIG_INVALID);
        }

        return hash_hkdf('sha256', $key, 32, 'email-verification-v1');
    }
}
