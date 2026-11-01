<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\RememberTokenColumn;
use App\Enums\TableName;
use App\Enums\UserColumn;
use DateTimeImmutable;
use DateTimeZone;

#[Table(TableName::REMEMBER_TOKENS)]
#[Fillable(
    RememberTokenColumn::USER_ID,
    RememberTokenColumn::SELECTOR,
    RememberTokenColumn::VALIDATOR_HASH,
    RememberTokenColumn::EXPIRES_AT,
    RememberTokenColumn::LAST_USED_AT,
    RememberTokenColumn::IP_ADDRESS,
    RememberTokenColumn::USER_AGENT_HASH,
)]
#[Hidden(RememberTokenColumn::VALIDATOR_HASH)]
final class UserRememberToken extends BaseEntity
{
    public function userId(): ?int
    {
        $id = $this->get(RememberTokenColumn::USER_ID);

        return is_numeric($id) ? (int) $id : null;
    }

    public function selector(): string
    {
        $val = $this->get(RememberTokenColumn::SELECTOR);

        return is_string($val) ? $val : '';
    }

    public function validatorHash(): string
    {
        $val = $this->get(RememberTokenColumn::VALIDATOR_HASH);

        return is_string($val) ? $val : '';
    }

    public function expiresAt(): string
    {
        $val = $this->get(RememberTokenColumn::EXPIRES_AT);

        return is_string($val) ? $val : '';
    }

    public function isExpired(): bool
    {
        $exp = $this->expiresAt();
        if ($exp === '') {
            return true;
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $expiry = new DateTimeImmutable($exp, new DateTimeZone('UTC'));

        return $now > $expiry;
    }

    public function user(): Relation
    {
        return $this->belongsTo(User::class, RememberTokenColumn::USER_ID, UserColumn::ID);
    }
}
