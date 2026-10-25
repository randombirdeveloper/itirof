<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Contracts\TranslatorInterface;
use App\Enums\Locale;
use Extensions\Confession\Entities\Faq;
use Extensions\Confession\Entities\KvkkMatrixRow;
use Extensions\Confession\Enums\FaqGroup;
use Extensions\Confession\Repositories\FaqRepository;
use Extensions\Confession\Repositories\KvkkMatrixRepository;

final readonly class FaqService
{
    public function __construct(
        private FaqRepository $faqs,
        private KvkkMatrixRepository $kvkk,
        private TranslatorInterface $translator,
    ) {}

    public function getByGroup(FaqGroup|string $group, int $limit = 10, ?Locale $locale = null): array
    {
        $groupEnum = $group instanceof FaqGroup ? $group : (FaqGroup::tryFrom($group) ?? FaqGroup::HOME);
        $activeLocale = $locale ?? $this->translator->locale();
        $items = [];
        foreach ($this->faqs->findByGroupWithTranslations($groupEnum, $limit) as $faq) {
            if ($faq instanceof Faq) {
                $qa = $this->faqs->resolveQuestionAndAnswer($faq, $activeLocale);
                $items[] = [
                    'id' => $faq->id() ?? 0,
                    'question' => $qa['question'],
                    'answer' => $qa['answer'],
                ];
            }
        }

        return $items;
    }

    public function getKvkkMatrixRows(?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $rows = [];
        foreach ($this->kvkk->findActiveOrderedWithTranslations() as $row) {
            if ($row instanceof KvkkMatrixRow) {
                $fields = $this->kvkk->resolveRowFields($row, $activeLocale);
                $rows[] = [
                    'id' => $row->id() ?? 0,
                    'data_category' => $fields['data_category'],
                    'purpose' => $fields['purpose'],
                    'processing_purpose' => $fields['purpose'],
                    'legal_basis' => $fields['legal_basis'],
                    'status_badge' => $fields['legal_basis'],
                    'is_safe_badge' => true,
                    'retention_period' => $fields['retention_period'],
                ];
            }
        }

        return $rows;
    }
}
