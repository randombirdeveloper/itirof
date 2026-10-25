<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Entities\EntityCollection;
use App\Enums\Locale;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\Faq;
use Extensions\Confession\Entities\FaqTranslation;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionRelation;
use Extensions\Confession\Enums\FaqGroup;

final class FaqRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Faq::class;
    }

    public function findByGroupWithTranslations(FaqGroup $group, int $limit = 10): EntityCollection
    {
        return $this->query()
            ->where(ConfessionColumn::GROUP_KEY, $group->value)
            ->where(ConfessionColumn::IS_ACTIVE, 1)
            ->orderBy(ConfessionColumn::POSITION, SortDirection::ASC)
            ->with([ConfessionRelation::TRANSLATIONS])
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function resolveQuestionAndAnswer(Faq $faq, Locale $locale): array
    {
        $translations = $faq->relation(ConfessionRelation::TRANSLATIONS);
        if (!$translations instanceof EntityCollection) {
            return ['question' => '', 'answer' => ''];
        }

        $fallbackQ = '';
        $fallbackA = '';
        foreach ($translations as $tr) {
            if (!$tr instanceof FaqTranslation) {
                continue;
            }
            if ($tr->locale() === $locale->value && $tr->question() !== '') {
                return ['question' => $tr->question(), 'answer' => $tr->answer()];
            }
            if ($tr->locale() === Locale::EN->value || $fallbackQ === '') {
                $fallbackQ = $tr->question();
                $fallbackA = $tr->answer();
            }
        }

        return ['question' => $fallbackQ, 'answer' => $fallbackA];
    }

    public function save(Faq $faq): Faq
    {
        return $faq->save();
    }
}
