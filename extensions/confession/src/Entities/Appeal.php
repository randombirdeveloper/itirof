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
    ConfessionColumn::TARGET_CONTENT_TYPE,
    ConfessionColumn::REASON,
    ConfessionColumn::URGENCY_LEVEL,
    ConfessionColumn::REQUESTED_ACTION,
    ConfessionColumn::NOTIFICATION_PREFERENCE,
    ConfessionColumn::APPLICANT_TYPE,
    ConfessionColumn::APPLICANT_FULL_NAME,
    ConfessionColumn::CONTACT_EMAIL,
    ConfessionColumn::CONTACT_PHONE,
    ConfessionColumn::CONTENT_URL,
    ConfessionColumn::EVIDENCE_REFERENCE,
    ConfessionColumn::DETAILS,
    ConfessionColumn::CONSENT_GIVEN,
    ConfessionColumn::GOOD_FAITH_DECLARED,
    ConfessionColumn::STATUS,
    ConfessionColumn::VERSION,
)]
#[Hidden(
    ConfessionColumn::CONTACT_EMAIL,
    ConfessionColumn::CONTACT_PHONE,
    ConfessionColumn::APPLICANT_FULL_NAME,
)]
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

    public function targetContentType(): string
    {
        $raw = $this->get(ConfessionColumn::TARGET_CONTENT_TYPE);

        return is_string($raw) && $raw !== '' ? $raw : 'confession';
    }

    public function reason(): string
    {
        $raw = $this->get(ConfessionColumn::REASON);

        return is_string($raw) ? $raw : '';
    }

    public function urgencyLevel(): string
    {
        $raw = $this->get(ConfessionColumn::URGENCY_LEVEL);

        return is_string($raw) && $raw !== '' ? $raw : 'normal';
    }

    public function requestedAction(): string
    {
        $raw = $this->get(ConfessionColumn::REQUESTED_ACTION);

        return is_string($raw) && $raw !== '' ? $raw : 'full_removal';
    }

    public function notificationPreference(): string
    {
        $raw = $this->get(ConfessionColumn::NOTIFICATION_PREFERENCE);

        return is_string($raw) && $raw !== '' ? $raw : 'email_and_code';
    }

    public function applicantType(): string
    {
        $raw = $this->get(ConfessionColumn::APPLICANT_TYPE);

        return is_string($raw) ? $raw : '';
    }

    public function applicantFullName(): string
    {
        $raw = $this->get(ConfessionColumn::APPLICANT_FULL_NAME);

        return is_string($raw) ? $raw : '';
    }

    public function contactEmail(): string
    {
        $raw = $this->get(ConfessionColumn::CONTACT_EMAIL);

        return is_string($raw) ? $raw : '';
    }

    public function contactPhone(): string
    {
        $raw = $this->get(ConfessionColumn::CONTACT_PHONE);

        return is_string($raw) ? $raw : '';
    }

    public function contentUrl(): string
    {
        $raw = $this->get(ConfessionColumn::CONTENT_URL);

        return is_string($raw) ? $raw : '';
    }

    public function evidenceReference(): string
    {
        $raw = $this->get(ConfessionColumn::EVIDENCE_REFERENCE);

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

    public function goodFaithDeclared(): bool
    {
        return (bool) $this->get(ConfessionColumn::GOOD_FAITH_DECLARED);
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
