<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Entities\User;

interface AuthServiceInterface
{
    public function hashPassword(string $plainPassword): string;

    public function attemptLogin(string $email, string $plainPassword, ?string $ipAddress = null): User;

    public function logout(?string $ipAddress = null): void;

    public function currentUser(): ?User;
}
