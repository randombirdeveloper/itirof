<?php

declare(strict_types=1);

namespace Extensions\Franchise\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Franchise\Enums\FranchiseColumn;
use Extensions\Franchise\Enums\FranchiseSiteStatus;
use Extensions\Franchise\Enums\FranchiseTable;

#[Table(FranchiseTable::SITES)]
#[Fillable(
    FranchiseColumn::SUBDOMAIN,
    FranchiseColumn::TABLE_PREFIX,
    FranchiseColumn::TITLE,
    FranchiseColumn::DESCRIPTION,
    FranchiseColumn::OWNER_USER_ID,
    FranchiseColumn::OWNER_EMAIL,
    FranchiseColumn::STATUS,
    FranchiseColumn::PROVISIONING_STEP,
    FranchiseColumn::CLOSED_AT,
)]
#[Hidden]
final class FranchiseSite extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function subdomain(): string
    {
        $val = $this->get(FranchiseColumn::SUBDOMAIN);

        return is_string($val) ? $val : '';
    }

    public function tablePrefix(): string
    {
        $val = $this->get(FranchiseColumn::TABLE_PREFIX);

        return is_string($val) ? $val : '';
    }

    public function title(): string
    {
        $val = $this->get(FranchiseColumn::TITLE);

        return is_string($val) ? $val : '';
    }

    public function description(): string
    {
        $val = $this->get(FranchiseColumn::DESCRIPTION);

        return is_string($val) ? $val : '';
    }

    public function ownerUserId(): ?int
    {
        $val = $this->get(FranchiseColumn::OWNER_USER_ID);

        return is_numeric($val) ? (int) $val : null;
    }

    public function ownerEmail(): string
    {
        $val = $this->get(FranchiseColumn::OWNER_EMAIL);

        return is_string($val) ? $val : '';
    }

    public function status(): FranchiseSiteStatus
    {
        $val = $this->get(FranchiseColumn::STATUS);

        return is_string($val)
            ? (FranchiseSiteStatus::tryFrom($val) ?? FranchiseSiteStatus::ACTIVE)
            : FranchiseSiteStatus::ACTIVE;
    }

    public function provisioningStep(): string
    {
        $val = $this->get(FranchiseColumn::PROVISIONING_STEP);

        return is_string($val) ? $val : 'completed';
    }

    public function closedAt(): ?string
    {
        $val = $this->get(FranchiseColumn::CLOSED_AT);

        return is_string($val) && $val !== '' ? $val : null;
    }
}
