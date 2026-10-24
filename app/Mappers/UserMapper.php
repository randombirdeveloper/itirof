<?php

declare(strict_types=1);

namespace App\Mappers;

use App\DTO\Response\UserResponse;
use App\Entities\User;
use App\Enums\UserColumn;

final readonly class UserMapper
{
    public function toResponse(User $user): UserResponse
    {
        $createdAt = $user->get(UserColumn::CREATED_AT);

        return new UserResponse(
            id: $user->id() ?? 0,
            name: $user->name(),
            email: $user->email(),
            statusLabelKey: $user->status()->label(),
            createdAtIso: is_string($createdAt) && $createdAt !== '' ? $createdAt : '1970-01-01T00:00:00+00:00',
        );
    }
}
