<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\Locale;
use App\Enums\SecurityEvent;
use App\Exceptions\ValidationException;
use Extensions\Confession\ConfessionProvider;
use Extensions\Confession\DTO\Request\CreateAppealRequest;
use Extensions\Confession\Entities\Appeal;
use Extensions\Confession\Enums\AppealReason;
use Extensions\Confession\Enums\AppealStatus;
use Extensions\Confession\Enums\ApplicantType;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Repositories\AppealRepository;

final readonly class AppealService
{
    public function __construct(
        private AppealRepository $appeals,
        private SanitizerInterface $sanitizer,
        private AuditLoggerInterface $audit,
        private ?TranslatorInterface $translator = null,
    ) {}

    public function create(CreateAppealRequest $dto, ?int $userId = null, ?string $ip = null): Appeal
    {
        $reason = AppealReason::tryFrom($dto->reason);
        if ($reason === null) {
            throw new ValidationException(['reason' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        }

        $applicantType = ApplicantType::tryFrom($dto->applicant_type);
        if ($applicantType === null) {
            throw new ValidationException(['applicant_type' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        }

        if ($dto->consent_given !== 1) {
            throw new ValidationException(['consent_given' => [ConfessionLang::ERROR_CONSENT_REQUIRED->value]]);
        }

        $trackingCode = 'TRK-' . gmdate('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $appeal = $this->appeals->save(new Appeal([
            ConfessionColumn::TRACKING_CODE->value => $trackingCode,
            ConfessionColumn::CONFESSION_REF->value => $this->sanitizer->cleanText($dto->confession_ref),
            ConfessionColumn::REASON->value => $reason->value,
            ConfessionColumn::APPLICANT_TYPE->value => $applicantType->value,
            ConfessionColumn::CONTACT_EMAIL->value => $this->sanitizer->cleanText($dto->contact_email),
            ConfessionColumn::DETAILS->value => $this->sanitizer->cleanText($dto->details),
            ConfessionColumn::CONSENT_GIVEN->value => 1,
            ConfessionColumn::STATUS->value => AppealStatus::PENDING->value,
            ConfessionColumn::VERSION->value => 1,
        ]));

        $this->audit->record(
            SecurityEvent::EXTENSION_ACTION,
            $userId,
            [
                'extension' => ConfessionProvider::VENDOR_NAMESPACE,
                'action' => 'appeal.create',
                'tracking_code' => $trackingCode,
            ],
            $ip,
        );

        return $appeal;
    }

    public function findStatusByTrackingCode(string $trackingCode, ?Locale $locale = null): ?array
    {
        $clean = strtoupper(trim($trackingCode));
        if ($clean === '' || preg_match('/^TRK-[0-9]{4}-[A-F0-9]{6}$/', $clean) !== 1) {
            return null;
        }

        $appeal = $this->appeals->findByTrackingCode($clean);
        if ($appeal === null) {
            return null;
        }

        $activeLocale = $locale ?? ($this->translator?->locale() ?? Locale::EN);
        $statusLabel = $this->translator !== null
            ? $this->translator->get($appeal->status()->label(), [], $activeLocale, ConfessionProvider::VENDOR_NAMESPACE)
            : $appeal->status()->value;
        $createdAt = $appeal->get(ConfessionColumn::CREATED_AT);
        $updatedAt = $appeal->get(ConfessionColumn::UPDATED_AT);

        return [
            'tracking_code' => $appeal->trackingCode(),
            'confession_ref' => $appeal->confessionRef(),
            'status' => $appeal->status()->value,
            'status_label' => $statusLabel,
            'created_at' => is_string($createdAt) ? $createdAt : '',
            'updated_at' => is_string($updatedAt) ? $updatedAt : '',
        ];
    }
}
