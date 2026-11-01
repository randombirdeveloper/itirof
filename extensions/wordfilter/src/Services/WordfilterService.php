<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Services;

use App\DTO\ContentScreeningResult;
use App\DTO\ContentScreeningSubject;
use App\Enums\ScreeningDecision;
use Extensions\Wordfilter\DTO\Request\DeleteWordfilterTermRequest;
use Extensions\Wordfilter\DTO\Request\StoreWordfilterTermRequest;
use Extensions\Wordfilter\DTO\Request\ToggleWordfilterTermRequest;
use Extensions\Wordfilter\DTO\Request\UpdateWordfilterSettingsRequest;
use Extensions\Wordfilter\Entities\WordfilterHit;
use Extensions\Wordfilter\Entities\WordfilterTerm;
use Extensions\Wordfilter\Enums\WordfilterAction;
use Extensions\Wordfilter\Enums\WordfilterColumn;
use Extensions\Wordfilter\Enums\WordfilterLang;
use Extensions\Wordfilter\Enums\WordfilterMatchMode;
use Extensions\Wordfilter\Repositories\WordfilterHitRepository;
use Extensions\Wordfilter\Repositories\WordfilterSettingRepository;
use Extensions\Wordfilter\Repositories\WordfilterTermRepository;
use Extensions\Wordfilter\WordfilterProvider;

final readonly class WordfilterService
{
    public function __construct(
        private WordfilterTermRepository $terms = new WordfilterTermRepository(),
        private WordfilterSettingRepository $settings = new WordfilterSettingRepository(),
        private WordfilterHitRepository $hits = new WordfilterHitRepository(),
        private TermNormalizer $normalizer = new TermNormalizer(),
    ) {}

    public function screen(ContentScreeningResult $current, ContentScreeningSubject $subject): ContentScreeningResult
    {
        if ($current->decision === ScreeningDecision::REJECTED) {
            return $current;
        }
        $config = $this->getSettings();
        if (!$config['enabled']) {
            return $current;
        }

        $activeTerms = $this->terms->findActive();
        $actionMode = WordfilterAction::tryFrom(is_string($config['action_mode'] ?? null) ? $config['action_mode'] : '') ?? WordfilterAction::REJECT;
        $maskedFields = $current->maskedFields;

        foreach ($subject->fields as $field => $value) {
            if (!is_string($field) || !is_string($value) || trim($value) === '') {
                continue;
            }
            $workingValue = $value;
            foreach ($activeTerms as $termEntity) {
                if (!$termEntity instanceof WordfilterTerm) {
                    continue;
                }
                $normalized = $termEntity->normalizedTerm();
                $mode = WordfilterMatchMode::tryFrom($termEntity->matchMode()) ?? WordfilterMatchMode::WORD;

                if ($this->normalizer->matches($workingValue, $normalized, $mode)) {
                    $termId = (int) ($termEntity->id() ?? 0);
                    if ($termId > 0) {
                        $this->terms->incrementHitCount($termId, 1);
                    }
                    $this->hits->record($termId, $subject->context, $field, hash('sha256', $value));

                    if ($actionMode === WordfilterAction::MASK) {
                        $rawTerm = preg_quote($termEntity->term(), '/');
                        $workingValue = (string) preg_replace('/' . $rawTerm . '/iu', '***', $workingValue);
                        $maskedFields[$field] = $workingValue;
                        continue;
                    }
                    if ($actionMode === WordfilterAction::FLAG) {
                        return ContentScreeningResult::flagged(WordfilterProvider::VENDOR_NAMESPACE, $field, $maskedFields);
                    }

                    if ($config['reveal_term']) {
                        return ContentScreeningResult::rejected(
                            field: $field,
                            langKey: WordfilterLang::ERROR_REJECTED_REVEALED->value,
                            source: WordfilterProvider::VENDOR_NAMESPACE,
                            params: ['term' => $termEntity->term()],
                            translationNamespace: WordfilterProvider::VENDOR_NAMESPACE,
                        );
                    }

                    return ContentScreeningResult::rejected(
                        field: $field,
                        langKey: WordfilterLang::ERROR_REJECTED_GENERIC->value,
                        source: WordfilterProvider::VENDOR_NAMESPACE,
                        translationNamespace: WordfilterProvider::VENDOR_NAMESPACE,
                    );
                }
            }
        }

        return $maskedFields !== [] ? ContentScreeningResult::allowed($maskedFields) : $current;
    }

    public function getSettings(): array
    {
        $map = $this->settings->getMap();
        $rawMode = is_string($map['action_mode'] ?? null) ? $map['action_mode'] : '';
        $actionMode = WordfilterAction::tryFrom($rawMode) ?? WordfilterAction::REJECT;

        return [
            'enabled' => ($map['enabled'] ?? '1') === '1',
            'reveal_term' => ($map['reveal_term'] ?? '1') === '1',
            'action_mode' => $actionMode->value,
        ];
    }

    public function updateSettings(UpdateWordfilterSettingsRequest $request): array
    {
        $actionMode = WordfilterAction::tryFrom(strtolower(trim($request->action_mode))) ?? WordfilterAction::REJECT;
        $this->settings->upsert('enabled', $request->enabled === 1 ? '1' : '0');
        $this->settings->upsert('reveal_term', $request->reveal_term === 1 ? '1' : '0');
        $this->settings->upsert('action_mode', $actionMode->value);

        return $this->getSettings();
    }

    public function storeTerms(StoreWordfilterTermRequest $request): array
    {
        $mode = WordfilterMatchMode::tryFrom($request->match_mode) ?? WordfilterMatchMode::WORD;
        $parts = preg_split('/[\r\n,]+/', $request->terms) ?: [];
        $added = [];

        foreach ($parts as $rawPart) {
            $display = trim($rawPart);
            if ($display === '') {
                continue;
            }
            $normalized = $this->normalizer->normalize($display);
            if ($normalized === '' || mb_strlen($normalized, 'UTF-8') < 2) {
                continue;
            }
            $existing = $this->terms->findByNormalizedAndMode($normalized, $mode->value);
            if ($existing instanceof WordfilterTerm) {
                $existing->fill([
                    WordfilterColumn::TERM->value => mb_substr($display, 0, 120, 'UTF-8'),
                    WordfilterColumn::IS_ACTIVE->value => 1,
                ]);
                $saved = $this->terms->save($existing);
                $added[] = $this->formatTerm($saved);
                continue;
            }
            $term = new WordfilterTerm([
                WordfilterColumn::TERM->value => mb_substr($display, 0, 120, 'UTF-8'),
                WordfilterColumn::NORMALIZED_TERM->value => mb_substr($normalized, 0, 120, 'UTF-8'),
                WordfilterColumn::MATCH_MODE->value => $mode->value,
                WordfilterColumn::IS_ACTIVE->value => 1,
                WordfilterColumn::HIT_COUNT->value => 0,
            ]);
            $saved = $this->terms->save($term);
            $added[] = $this->formatTerm($saved);
        }

        return ['count' => count($added), 'items' => $added];
    }

    public function updateTerm(\Extensions\Wordfilter\DTO\Request\UpdateWordfilterTermRequest $request): array
    {
        $term = $this->terms->findById($request->term_id);
        if (!$term instanceof WordfilterTerm) {
            return [];
        }
        $display = trim($request->term);
        $normalized = $this->normalizer->normalize($display);
        if ($normalized === '' || mb_strlen($normalized, 'UTF-8') < 2) {
            return $this->formatTerm($term);
        }
        $mode = WordfilterMatchMode::tryFrom($request->match_mode) ?? WordfilterMatchMode::WORD;
        $term->fill([
            WordfilterColumn::TERM->value => mb_substr($display, 0, 120, 'UTF-8'),
            WordfilterColumn::NORMALIZED_TERM->value => mb_substr($normalized, 0, 120, 'UTF-8'),
            WordfilterColumn::MATCH_MODE->value => $mode->value,
        ]);

        return $this->formatTerm($this->terms->save($term));
    }

    public function toggleTerm(ToggleWordfilterTermRequest $request): array
    {
        $term = $this->terms->findById($request->term_id);
        if (!$term instanceof WordfilterTerm) {
            return [];
        }
        $term->fill([WordfilterColumn::IS_ACTIVE->value => $term->isActive() ? 0 : 1]);

        return $this->formatTerm($this->terms->save($term));
    }

    public function deleteTerm(DeleteWordfilterTermRequest $request): void
    {
        $this->terms->deleteById($request->term_id);
    }

    public function listForAdmin(): array
    {
        $items = [];
        foreach ($this->terms->findAllOrdered() as $term) {
            if ($term instanceof WordfilterTerm) {
                $items[] = $this->formatTerm($term);
            }
        }
        $recentHits = [];
        foreach ($this->hits->findRecent(20) as $hit) {
            if ($hit instanceof WordfilterHit) {
                $recentHits[] = [
                    'id' => (int) ($hit->id() ?? 0),
                    'term_id' => $hit->termId(),
                    'context_type' => $hit->contextType(),
                    'field_name' => $hit->fieldName(),
                    'created_at' => $hit->createdAt(),
                ];
            }
        }

        return [
            'terms' => $items,
            'recent_hits' => $recentHits,
            'total_hits' => $this->hits->countAll(),
            'settings' => $this->getSettings(),
        ];
    }

    private function formatTerm(WordfilterTerm $term): array
    {
        return [
            'id' => (int) ($term->id() ?? 0),
            'term' => $term->term(),
            'normalized_term' => $term->normalizedTerm(),
            'match_mode' => $term->matchMode(),
            'is_active' => $term->isActive(),
            'hit_count' => $term->hitCount(),
        ];
    }
}
