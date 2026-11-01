<?php

declare(strict_types=1);

namespace App\Security;

use App\Config\ConfigRepository;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\SessionInterface;
use App\Enums\CacheKey;
use App\Enums\ConfigKey;
use App\Enums\SessionKey;

final class SessionManager implements SessionInterface
{
    private string $sessionId = '';
    private array $data = [];
    private bool $persisted = false;

    public function __construct(
        private readonly CacheStoreInterface $cache,
        private readonly ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function start(?string $incomingId = null, ?int $nowTimestamp = null): string
    {
        $now = $nowTimestamp ?? time();
        $absoluteTtl = $this->config->getInt(ConfigKey::SECURITY_SESSION_TTL, 43200);
        $idleTtl = $this->config->getInt(ConfigKey::SECURITY_SESSION_IDLE_TTL, 14400);

        if ($incomingId !== null && $this->isValidIdFormat($incomingId)) {
            $stored = $this->cache->getScoped(CacheKey::SESSION, $incomingId);
            if (is_array($stored)) {
                $createdAt = is_numeric($stored[SessionKey::CREATED_AT->value] ?? null)
                    ? (int) $stored[SessionKey::CREATED_AT->value]
                    : $now;
                $lastActive = is_numeric($stored[SessionKey::LAST_ACTIVE_AT->value] ?? null)
                    ? (int) $stored[SessionKey::LAST_ACTIVE_AT->value]
                    : $now;

                if (($now - $createdAt) <= $absoluteTtl && ($now - $lastActive) <= $idleTtl) {
                    $this->sessionId = $incomingId;
                    $this->data = $stored;
                    $this->data[SessionKey::LAST_ACTIVE_AT->value] = $now;
                    $this->persist();

                    return $this->sessionId;
                }

                $this->cache->deleteScoped(CacheKey::SESSION, $incomingId);
            }
        }

        $this->sessionId = bin2hex(random_bytes(32));
        $this->data = [
            SessionKey::CREATED_AT->value => $now,
            SessionKey::LAST_ACTIVE_AT->value => $now,
        ];
        $this->persisted = false;

        return $this->sessionId;
    }

    public function id(): string
    {
        if ($this->sessionId === '') {
            return $this->start();
        }

        return $this->sessionId;
    }

    public function get(SessionKey|string $key, mixed $default = null): mixed
    {
        $this->ensureStarted();
        $name = $key instanceof SessionKey ? $key->value : $key;

        return $this->data[$name] ?? $default;
    }

    public function set(SessionKey|string $key, mixed $value): void
    {
        $this->ensureStarted();
        $name = $key instanceof SessionKey ? $key->value : $key;
        $this->data[$name] = $value;
        $this->persist();
    }

    public function remove(SessionKey|string $key): void
    {
        $this->ensureStarted();
        $name = $key instanceof SessionKey ? $key->value : $key;
        unset($this->data[$name]);
        if ($this->persisted) {
            $this->persist();
        }
    }

    public function regenerateId(?int $nowTimestamp = null): string
    {
        $this->ensureStarted();
        $now = $nowTimestamp ?? time();
        if ($this->sessionId !== '' && $this->persisted) {
            $this->cache->deleteScoped(CacheKey::SESSION, $this->sessionId);
        }

        $this->sessionId = bin2hex(random_bytes(32));
        $this->data[SessionKey::CREATED_AT->value] ??= $now;
        $this->data[SessionKey::LAST_ACTIVE_AT->value] = $now;
        $this->persist();

        return $this->sessionId;
    }

    public function destroy(): void
    {
        if ($this->sessionId !== '' && $this->persisted) {
            $this->cache->deleteScoped(CacheKey::SESSION, $this->sessionId);
        }
        $this->sessionId = '';
        $this->data = [];
        $this->persisted = false;
    }

    public function all(): array
    {
        $this->ensureStarted();

        return $this->data;
    }

    public function isPersisted(): bool
    {
        return $this->persisted;
    }

    public function cookieHeader(bool $secure = true): string
    {
        $id = $this->id();
        $ttl = $this->config->getInt(ConfigKey::SECURITY_SESSION_TTL, 43200);
        $cookieName = $secure ? '__Host-sid' : 'sid';
        $flags = ['Path=/', 'Max-Age=' . $ttl, 'HttpOnly', 'SameSite=Lax'];
        if ($secure) {
            $flags[] = 'Secure';
        }

        return $cookieName . '=' . $id . '; ' . implode('; ', $flags);
    }

    public function flash(string $message, string $type = 'success'): void
    {
        $this->ensureStarted();
        $this->data[SessionKey::FLASH_MESSAGE->value] = $message;
        $this->data[SessionKey::FLASH_TYPE->value] = $type;
        $this->persist();
    }

    public function pullFlash(): ?array
    {
        if ($this->sessionId === '') {
            return null;
        }
        $msg = $this->data[SessionKey::FLASH_MESSAGE->value] ?? null;
        $type = $this->data[SessionKey::FLASH_TYPE->value] ?? 'info';
        if (!is_string($msg) || $msg === '') {
            return null;
        }
        unset($this->data[SessionKey::FLASH_MESSAGE->value], $this->data[SessionKey::FLASH_TYPE->value]);
        if ($this->persisted) {
            $this->persist();
        }

        return [
            'message' => $msg,
            'type' => is_string($type) && $type !== '' ? $type : 'info',
        ];
    }

    private function ensureStarted(): void
    {
        if ($this->sessionId === '') {
            $this->start();
        }
    }

    private function persist(): void
    {
        $ttl = $this->config->getInt(ConfigKey::SECURITY_SESSION_TTL, 43200);
        $this->cache->setScoped(CacheKey::SESSION, $this->sessionId, $this->data, $ttl);
        $this->persisted = true;
    }

    private function isValidIdFormat(string $id): bool
    {
        return preg_match('/^[a-f0-9]{64}$/', $id) === 1;
    }
}
