<?php

declare(strict_types=1);

namespace Extensions\Franchise\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Franchise\Enums\FranchiseApplicationStatus;
use Extensions\Franchise\Enums\FranchiseColumn;
use Extensions\Franchise\Enums\FranchiseTable;

#[Table(FranchiseTable::APPLICATIONS)]
#[Fillable(
    FranchiseColumn::SUBDOMAIN,
    FranchiseColumn::TITLE,
    FranchiseColumn::APPLICANT_NAME,
    FranchiseColumn::APPLICANT_EMAIL,
    FranchiseColumn::MESSAGE,
    FranchiseColumn::STATUS,
    FranchiseColumn::IP_HASH,
    FranchiseColumn::REVIEWED_BY,
)]
#[Hidden(FranchiseColumn::IP_HASH)]
final class FranchiseApplication extends BaseEntity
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

    public function title(): string
    {
        $val = $this->get(FranchiseColumn::TITLE);

        return is_string($val) ? $val : '';
    }

    public function applicantName(): string
    {
        $val = $this->get(FranchiseColumn::APPLICANT_NAME);

        return is_string($val) ? $val : '';
    }

    public function applicantEmail(): string
    {
        $val = $this->get(FranchiseColumn::APPLICANT_EMAIL);

        return is_string($val) ? $val : '';
    }

    public function message(): string
    {
        $val = $this->get(FranchiseColumn::MESSAGE);

        return is_string($val) ? $val : '';
    }

    public function status(): FranchiseApplicationStatus
    {
        $val = $this->get(FranchiseColumn::STATUS);

        return is_string($val)
            ? (FranchiseApplicationStatus::tryFrom($val) ?? FranchiseApplicationStatus::PENDING)
            : FranchiseApplicationStatus::PENDING;
    }
}
