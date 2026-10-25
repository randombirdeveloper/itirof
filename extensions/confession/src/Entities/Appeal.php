<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Confession\Enums\AppealStatus;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::APPEALS)]
#[Fillable(
    ConfessionColumn::TRACKING_CODE,
    ConfessionColumn::CONFESSION_REF,
    ConfessionColumn::REASON,
    ConfessionColumn::APPLICANT_TYPE,
    ConfessionColumn::CONTACT_EMAIL,
    ConfessionColumn::DETAILS,
    ConfessionColumn::CONSENT_GIVEN,
    ConfessionColumn::STATUS,
    ConfessionColumn::VERSION,
)]
#[Hidden(ConfessionColumn::CONTACT_EMAIL)]
final class Appeal extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function trackingCode(): string
    {
        $raw = $this->get(ConfessionColumn::TRACKING_CODE);

        return is_string($raw) ? $raw : '';
    }

    public function confessionRef(): string
    {
        $raw = $this->get(ConfessionColumn::CONFESSION_REF);

        return is_string($raw) ? $raw : '';
    }

    public function reason(): string
    {
        $raw = $this->get(ConfessionColumn::REASON);

        return is_string($raw) ? $raw : '';
    }

    public function applicantType(): string
    {
        $raw = $this->get(ConfessionColumn::APPLICANT_TYPE);

        return is_string($raw) ? $raw : '';
    }

    public function contactEmail(): string
    {
        $raw = $this->get(ConfessionColumn::CONTACT_EMAIL);

        return is_string($raw) ? $raw : '';
    }

    public function details(): string
    {
        $raw = $this->get(ConfessionColumn::DETAILS);

        return is_string($raw) ? $raw : '';
    }

    public function consentGiven(): bool
    {
        return (bool) $this->get(ConfessionColumn::CONSENT_GIVEN);
    }

    public function status(): AppealStatus
    {
        $raw = $this->get(ConfessionColumn::STATUS);
        if ($raw instanceof AppealStatus) {
            return $raw;
        }

        return is_string($raw) ? (AppealStatus::tryFrom($raw) ?? AppealStatus::PENDING) : AppealStatus::PENDING;
    }
}
