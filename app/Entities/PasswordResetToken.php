<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\PasswordResetColumn;
use App\Enums\TableName;
use App\Enums\UserColumn;

#[Table(TableName::PASSWORD_RESETS)]
#[Fillable(
    PasswordResetColumn::USER_ID,
    PasswordResetColumn::TOKEN_HASH,
    PasswordResetColumn::EXPIRES_AT,
    PasswordResetColumn::USED_AT,
)]
#[Hidden(PasswordResetColumn::TOKEN_HASH)]
final class PasswordResetToken extends BaseEntity
{
    public function isUsed(): bool
    {
        $usedAt = $this->get(PasswordResetColumn::USED_AT);

        return is_string($usedAt) && $usedAt !== '';
    }

    public function user(): Relation
    {
        return $this->belongsTo(User::class, PasswordResetColumn::USER_ID, UserColumn::ID);
    }
}
