<?php

declare(strict_types=1);

namespace Extensions\Franchise\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Franchise\Enums\FranchiseColumn;
use Extensions\Franchise\Enums\FranchiseTable;

#[Table(FranchiseTable::TOKENS)]
#[Fillable(
    FranchiseColumn::SITE_ID,
    FranchiseColumn::OPERATOR_USER_ID,
    FranchiseColumn::TOKEN_HASH,
    FranchiseColumn::EXPIRES_AT,
    FranchiseColumn::USED_AT,
)]
#[Hidden(FranchiseColumn::TOKEN_HASH)]
final class FranchiseToken extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function siteId(): int
    {
        $val = $this->get(FranchiseColumn::SITE_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function operatorUserId(): int
    {
        $val = $this->get(FranchiseColumn::OPERATOR_USER_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function tokenHash(): string
    {
        $val = $this->get(FranchiseColumn::TOKEN_HASH);

        return is_string($val) ? $val : '';
    }

    public function expiresAt(): string
    {
        $val = $this->get(FranchiseColumn::EXPIRES_AT);

        return is_string($val) ? $val : '';
    }

    public function usedAt(): ?string
    {
        $val = $this->get(FranchiseColumn::USED_AT);

        return is_string($val) && $val !== '' ? $val : null;
    }
}
