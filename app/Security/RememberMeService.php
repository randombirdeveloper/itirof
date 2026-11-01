<?php

declare(strict_types=1);

namespace App\Security;

use App\Contracts\RememberTokenRepositoryInterface;
use App\Contracts\UserRepositoryInterface;
use App\Entities\User;
use App\Entities\UserRememberToken;
use App\Enums\RememberTokenColumn;
use App\Enums\UserStatus;
use App\Repositories\RememberTokenRepository;
use App\Repositories\UserRepository;
use DateTimeImmutable;
use DateTimeZone;

final readonly class RememberMeService
{
    public const string COOKIE_NAME = 'itirof_remember';
    public const int DEFAULT_TTL = 2592000;

    public function __construct(
        private RememberTokenRepositoryInterface $tokens = new RememberTokenRepository(),
        private UserRepositoryInterface $users = new UserRepository(),
    ) {}

    public function createToken(int $userId, ?string $ip = null, ?string $userAgent = null): string
    {
        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));
        $validatorHash = hash('sha256', $validator);
        $uaHash = is_string($userAgent) && $userAgent !== '' ? hash('sha256', $userAgent) : null;
        $expiresAt = (new DateTimeImmutable('+' . self::DEFAULT_TTL . ' seconds', new DateTimeZone('UTC')))->format(DATE_ATOM);

        $token = new UserRememberToken();
        $token->fill([
            RememberTokenColumn::USER_ID->value => $userId,
            RememberTokenColumn::SELECTOR->value => $selector,
            RememberTokenColumn::VALIDATOR_HASH->value => $validatorHash,
            RememberTokenColumn::EXPIRES_AT->value => $expiresAt,
            RememberTokenColumn::LAST_USED_AT->value => null,
            RememberTokenColumn::IP_ADDRESS->value => $ip,
            RememberTokenColumn::USER_AGENT_HASH->value => $uaHash,
        ]);
        $this->tokens->save($token);

        return $selector . ':' . $validator;
    }

    public function verifyAndRotate(string $cookieString, ?string $ip = null, ?string $userAgent = null): ?array
    {
        $parts = explode(':', $cookieString, 2);
        if (count($parts) !== 2) {
            return null;
        }

        [$selector, $validator] = $parts;
        if (strlen($selector) !== 32 || strlen($validator) !== 64 || !ctype_xdigit($selector) || !ctype_xdigit($validator)) {
            return null;
        }

        $token = $this->tokens->findBySelector($selector);
        if (!$token instanceof UserRememberToken || $token->isExpired()) {
            if ($token instanceof UserRememberToken) {
                $token->delete();
            }

            return null;
        }

        if (!hash_equals($token->validatorHash(), hash('sha256', $validator))) {
            $token->delete();

            return null;
        }

        $userId = $token->userId();
        if ($userId === null || $userId <= 0) {
            return null;
        }

        $user = $this->users->findById($userId);
        if (!$user instanceof User || $user->status() !== UserStatus::ACTIVE) {
            return null;
        }

        $newValidator = bin2hex(random_bytes(32));
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);
        $newExpiresAt = (new DateTimeImmutable('+' . self::DEFAULT_TTL . ' seconds', new DateTimeZone('UTC')))->format(DATE_ATOM);

        $token->set(RememberTokenColumn::VALIDATOR_HASH, hash('sha256', $newValidator));
        $token->set(RememberTokenColumn::LAST_USED_AT, $now);
        $token->set(RememberTokenColumn::EXPIRES_AT, $newExpiresAt);
        if ($ip !== null) {
            $token->set(RememberTokenColumn::IP_ADDRESS, $ip);
        }
        $this->tokens->save($token);

        return [
            'user' => $user,
            'new_cookie' => $selector . ':' . $newValidator,
        ];
    }

    public function revoke(string $cookieString): void
    {
        $parts = explode(':', $cookieString, 2);
        if (count($parts) === 2 && strlen($parts[0]) === 32 && ctype_xdigit($parts[0])) {
            $this->tokens->deleteBySelector($parts[0]);
        }
    }

    public function revokeAllForUser(int $userId): void
    {
        $this->tokens->deleteByUserId($userId);
    }

    public function cookieHeader(string $value, bool $isHttps, int $maxAge = self::DEFAULT_TTL): string
    {
        $cookie = self::COOKIE_NAME . '=' . urlencode($value) . '; Path=/; Max-Age=' . $maxAge . '; HttpOnly; SameSite=Lax';
        if ($isHttps) {
            $cookie .= '; Secure';
        }

        return $cookie;
    }

    public function clearCookieHeader(bool $isHttps): string
    {
        $cookie = self::COOKIE_NAME . '=deleted; Path=/; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; HttpOnly; SameSite=Lax';
        if ($isHttps) {
            $cookie .= '; Secure';
        }

        return $cookie;
    }
}
