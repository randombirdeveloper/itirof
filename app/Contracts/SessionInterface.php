<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\SessionKey;

interface SessionInterface
{
    public function start(?string $incomingId = null, ?int $nowTimestamp = null): string;

    public function id(): string;

    public function get(SessionKey|string $key, mixed $default = null): mixed;

    public function set(SessionKey|string $key, mixed $value): void;

    public function remove(SessionKey|string $key): void;

    public function regenerateId(?int $nowTimestamp = null): string;

    public function destroy(): void;

    public function all(): array;

    public function isPersisted(): bool;

    public function cookieHeader(bool $secure = true): string;

    public function flash(string $message, string $type = 'success'): void;

    public function pullFlash(): ?array;
}
