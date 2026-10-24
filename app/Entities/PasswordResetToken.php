<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\PivotColumn;
use App\Enums\TableName;
use App\Enums\UserColumn;

#[Table(TableName::PASSWORD_RESETS)]
#[Fillable(PivotColumn::USER_ID, 'token_hash', 'expires_at', 'used_at')]
#[Hidden('token_hash')]
final class PasswordResetToken extends BaseEntity
{
    public function isUsed(): bool
    {
        $usedAt = $this->get('used_at');

        return is_string($usedAt) && $usedAt !== '';
    }

    public function user(): Relation
    {
        return $this->belongsTo(User::class, PivotColumn::USER_ID, UserColumn::ID);
    }
}
