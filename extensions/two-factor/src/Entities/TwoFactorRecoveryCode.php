<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\TwoFactor\Enums\TwoFactorColumn;
use Extensions\TwoFactor\Enums\TwoFactorTable;

#[Table(TwoFactorTable::RECOVERY_CODES)]
#[Fillable(
    TwoFactorColumn::USER_ID,
    TwoFactorColumn::CODE_HASH,
    TwoFactorColumn::IS_USED,
    TwoFactorColumn::USED_AT,
)]
#[Hidden(TwoFactorColumn::CODE_HASH)]
final class TwoFactorRecoveryCode extends BaseEntity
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

    public function codeHash(): string
    {
        $val = $this->get(TwoFactorColumn::CODE_HASH);

        return is_string($val) ? $val : '';
    }

    public function isUsed(): bool
    {
        $val = $this->get(TwoFactorColumn::IS_USED);

        return (is_numeric($val) ? (int) $val : 0) === 1;
    }

    public function usedAt(): ?string
    {
        $val = $this->get(TwoFactorColumn::USED_AT);

        return is_string($val) && $val !== '' ? $val : null;
    }
}
