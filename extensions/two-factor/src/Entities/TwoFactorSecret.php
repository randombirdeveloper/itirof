<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\TwoFactor\Enums\TwoFactorColumn;
use Extensions\TwoFactor\Enums\TwoFactorTable;

#[Table(TwoFactorTable::SECRETS)]
#[Fillable(
    TwoFactorColumn::USER_ID,
    TwoFactorColumn::SECRET_CIPHER,
    TwoFactorColumn::IS_CONFIRMED,
    TwoFactorColumn::LAST_USED_WINDOW,
    TwoFactorColumn::CONFIRMED_AT,
)]
#[Hidden(TwoFactorColumn::SECRET_CIPHER)]
final class TwoFactorSecret extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function userId(): int
    {
        $val = $this->get(TwoFactorColumn::USER_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function secretCipher(): string
    {
        $val = $this->get(TwoFactorColumn::SECRET_CIPHER);

        return is_string($val) ? $val : '';
    }

    public function isConfirmed(): bool
    {
        $val = $this->get(TwoFactorColumn::IS_CONFIRMED);

        return (is_numeric($val) ? (int) $val : 0) === 1;
    }

    public function lastUsedWindow(): int
    {
        $val = $this->get(TwoFactorColumn::LAST_USED_WINDOW);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function confirmedAt(): ?string
    {
        $val = $this->get(TwoFactorColumn::CONFIRMED_AT);

        return is_string($val) && $val !== '' ? $val : null;
    }

    public function createdAt(): string
    {
        $val = $this->get(TwoFactorColumn::CREATED_AT);

        return is_string($val) ? $val : '';
    }
}
