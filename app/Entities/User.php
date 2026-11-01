<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\Locale;
use App\Enums\PivotColumn;
use App\Enums\TableName;
use App\Enums\UserColumn;
use App\Enums\UserStatus;

#[Table(TableName::USERS)]
#[Fillable(
    UserColumn::NAME,
    UserColumn::EMAIL,
    UserColumn::PASSWORD_HASH,
    UserColumn::STATUS,
    UserColumn::LOCALE,
    UserColumn::EMAIL_VERIFIED_AT,
)]
#[Hidden(UserColumn::PASSWORD_HASH)]
final class User extends BaseEntity
{
    public function name(): string
    {
        $raw = $this->get(UserColumn::NAME);

        return is_string($raw) ? $raw : '';
    }

    public function email(): string
    {
        $raw = $this->get(UserColumn::EMAIL);

        return is_string($raw) ? $raw : '';
    }

    public function passwordHash(): string
    {
        $raw = $this->get(UserColumn::PASSWORD_HASH);

        return is_string($raw) ? $raw : '';
    }

    public function locale(): Locale
    {
        $raw = $this->get(UserColumn::LOCALE);

        return is_string($raw) ? (Locale::tryFrom($raw) ?? Locale::EN) : Locale::EN;
    }

    public function status(): UserStatus
    {
        $raw = $this->get(UserColumn::STATUS);

        return is_string($raw) ? (UserStatus::tryFrom($raw) ?? UserStatus::PENDING) : UserStatus::PENDING;
    }

    public function roles(): Relation
    {
        return $this->belongsToMany(Role::class, UserRole::class, PivotColumn::USER_ID, PivotColumn::ROLE_ID);
    }

    public function auditLogs(): Relation
    {
        return $this->hasMany(AuditLog::class, PivotColumn::USER_ID, UserColumn::ID);
    }

    public function passwordReset(): Relation
    {
        return $this->hasOne(PasswordResetToken::class, PivotColumn::USER_ID, UserColumn::ID);
    }

    public function rememberTokens(): Relation
    {
        return $this->hasMany(UserRememberToken::class, PivotColumn::USER_ID, UserColumn::ID);
    }
}
