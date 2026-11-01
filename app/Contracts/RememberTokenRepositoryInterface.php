<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Entities\EntityCollection;
use App\Entities\UserRememberToken;

interface RememberTokenRepositoryInterface
{
    public function findBySelector(string $selector): ?UserRememberToken;

    public function findByUserId(int $userId): EntityCollection;

    public function deleteBySelector(string $selector): void;

    public function deleteByUserId(int $userId): void;

    public function save(UserRememberToken $token): UserRememberToken;
}
