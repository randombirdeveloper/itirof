<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Services;

use App\Contracts\HookDispatcherInterface;
use App\Contracts\QueueInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\ContentScreeningResult;
use App\DTO\ContentScreeningSubject;
use App\Enums\HookName;
use App\Enums\Locale;
use App\Enums\QueueName;
use App\Enums\ScreeningDecision;
use App\I18n\Translator;
use Extensions\Aimoderation\AimoderationProvider;
use Extensions\Aimoderation\DTO\Request\TestAimoderationSampleRequest;
use Extensions\Aimoderation\DTO\Request\UpdateAimoderationSettingsRequest;
use Extensions\Aimoderation\Entities\AimoderationVerdict;
use Extensions\Aimoderation\Enums\AimoderationExecutionMode;
use Extensions\Aimoderation\Enums\AimoderationFailurePolicy;
use Extensions\Aimoderation\Enums\AimoderationLang;
use Extensions\Aimoderation\Enums\AiProvider;
use Extensions\Aimoderation\Enums\ModerationCategory;
use Extensions\Aimoderation\Jobs\AimoderationScreenJob;
use Extensions\Aimoderation\Repositories\AimoderationSettingRepository;
use Extensions\Aimoderation\Repositories\AimoderationUsageRepository;
use Extensions\Aimoderation\Repositories\AimoderationVerdictRepository;

final readonly class AimoderationService
{
    private const int SEXUAL_MINORS_CEILING = 20;

    public function __construct(
        private AimoderationSettingRepository $settings = new AimoderationSettingRepository(),
        private AimoderationVerdictRepository $verdicts = new AimoderationVerdictRepository(),
        private AimoderationUsageRepository $usage = new AimoderationUsageRepository(),
        private AiProviderClient $client = new AiProviderClient(),
        private TranslatorInterface $translator = new Translator(),
        private ?QueueInterface $queue = null,
        private ?HookDispatcherInterface $hooks = null,
    ) {}

    public function screen(ContentScreeningResult $current, ContentScreeningSubject $subject, bool $forceSync = false): ContentScreeningResult
    {
        if ($current->decision === ScreeningDecision::REJECTED) {
            return $current;
        }
        $map = $this->settings->getMap();
        if ($this->settings->str($map, 'enabled', '1') !== '1') {
            return $current;
        }

        $combinedParts = [];
        $primaryField = 'body';
        foreach ($subject->fields as $field => $val) {
            if (is_string($field) && is_string($val) && trim($val) !== '') {
                if ($combinedParts === []) {
                    $primaryField = $field;
                }
                $combinedParts[] = trim($val);
            }
        }
        if ($combinedParts === []) {
            return $current;
        }

        $text = implode("\n", $combinedParts);
        $contentHash = hash('sha256', $text);
        $primary = AiProvider::tryFrom($this->settings->str($map, 'primary_provider', 'deepseek')) ?? AiProvider::DEEPSEEK;

        $cached = $this->verdicts->findByHashAndProvider($contentHash, $primary->value);
        if ($cached instanceof AimoderationVerdict) {
            return $this->resultFromDecision($cached->decision(), $cached->topCategory(), $primaryField, $subject->locale, $current);
        }

        $mode = AimoderationExecutionMode::tryFrom($this->settings->str($map, 'execution_mode', 'sync')) ?? AimoderationExecutionMode::SYNC;
        if (!$forceSync && $mode === AimoderationExecutionMode::ASYNC && $this->queue !== null) {
            $this->queue->push(AimoderationScreenJob::JOB_KEY, [
                'context' => $subject->context, 'fields' => $subject->fields, 'target_id' => $subject->targetId,
                'locale' => $subject->locale->value, 'actor_id' => $subject->actorId, 'content_hash' => $contentHash,
            ], QueueName::MODERATION);

            return ContentScreeningResult::flagged($primaryField, AimoderationProvider::VENDOR_NAMESPACE);
        }

        $model = $this->settings->str($map, 'model', $primary->defaultModel());
        $fallbackRaw = $this->settings->str($map, 'fallback_provider', '');
        $rejectThreshold = max(20, min(100, $this->settings->num($map, 'reject_threshold', 70)));
        $reviewThreshold = min($rejectThreshold, max(10, min(95, $this->settings->num($map, 'review_threshold', 45))));
        $dailyCap = max(10, $this->settings->num($map, 'daily_cap', 2000));
        $timeout = max(1, min(5, $this->settings->num($map, 'timeout_seconds', 3)));
        $failurePolicy = $this->settings->str($map, 'failure_policy', 'pending');

        $today = gmdate('Y-m-d');
        if ($this->usage->getTodayRequestCount($today) >= $dailyCap) {
            return $this->applyFailurePolicy($failurePolicy, $primaryField, $current);
        }

        $eval = $this->client->evaluate($primary, $model, $text, $timeout);
        if ($eval === null && $fallbackRaw !== '') {
            $fallback = AiProvider::tryFrom($fallbackRaw);
            if ($fallback instanceof AiProvider && $fallback !== $primary) {
                $eval = $this->client->evaluate($fallback, $fallback->defaultModel(), $text, min(3, $timeout));
            }
        }

        if ($eval === null) {
            $this->usage->incrementUsage($today, $primary->value, 'error');

            return $this->applyFailurePolicy($failurePolicy, $primaryField, $current);
        }

        $scores = is_array($eval['scores'] ?? null) ? $eval['scores'] : [];
        $topCategory = $this->minorsTriggered($scores) ? ModerationCategory::SEXUAL_MINORS->value : $this->topCategory($scores);
        $maxScore = $this->maxScore($scores);
        $decision = $this->decide($scores, $maxScore, $rejectThreshold, $reviewThreshold);

        $usedProvider = is_string($eval['provider'] ?? null) ? $eval['provider'] : $primary->value;
        $usedModel = is_string($eval['model'] ?? null) ? $eval['model'] : $model;
        $latencyMs = is_int($eval['latency_ms'] ?? null) ? $eval['latency_ms'] : 1;

        $this->verdicts->upsertVerdict($contentHash, $usedProvider, $usedModel, $decision->value, $topCategory, $maxScore, $scores, $latencyMs);
        $this->usage->incrementUsage($today, $usedProvider, $decision->value);

        return $this->resultFromDecision($decision->value, $topCategory, $primaryField, $subject->locale, $current);
    }

    public function evaluateQueuedJob(array $payload): ContentScreeningResult
    {
        $context = is_string($payload['context'] ?? null) ? $payload['context'] : '';
        $fields = is_array($payload['fields'] ?? null) ? $payload['fields'] : [];
        $locale = Locale::tryFrom(is_string($payload['locale'] ?? null) ? $payload['locale'] : '') ?? Locale::EN;
        $actorId = is_int($payload['actor_id'] ?? null) ? $payload['actor_id'] : null;
        $targetId = is_int($payload['target_id'] ?? null) ? $payload['target_id'] : null;

        $result = $this->screen(ContentScreeningResult::allowed(), new ContentScreeningSubject($context, $fields, $locale, $actorId, $targetId), forceSync: true);
        $this->hooks?->dispatch(HookName::CONTENT_SCREEN_RESOLVED, [
            'context' => $context, 'fields' => $fields, 'decision' => $result->decision->value, 'target_id' => $targetId,
            'content_hash' => is_string($payload['content_hash'] ?? null) ? $payload['content_hash'] : '', 'actor_id' => $actorId,
        ]);

        return $result;
    }

    public function overrideVerdict(int $verdictId, string $decisionRaw): ?array
    {
        $decision = ScreeningDecision::tryFrom(strtolower(trim($decisionRaw))) ?? ScreeningDecision::ALLOWED;
        $updated = $this->verdicts->overrideDecision($verdictId, $decision->value);

        return $updated instanceof AimoderationVerdict ? ['id' => (int) ($updated->id() ?? 0), 'decision' => $updated->decision()] : null;
    }

    public function testSample(TestAimoderationSampleRequest $request): array
    {
        $map = $this->settings->getMap();
        $primary = AiProvider::tryFrom($this->settings->str($map, 'primary_provider', 'deepseek')) ?? AiProvider::DEEPSEEK;
        $model = $this->settings->str($map, 'model', $primary->defaultModel());
        $rejectThreshold = max(20, min(100, $this->settings->num($map, 'reject_threshold', 70)));
        $reviewThreshold = min($rejectThreshold, max(10, min(95, $this->settings->num($map, 'review_threshold', 45))));
        $eval = $this->client->evaluate($primary, $model, $request->sample_text, max(1, min(5, $this->settings->num($map, 'timeout_seconds', 3))));
        if ($eval === null) {
            return ['provider' => $primary->value, 'model' => $model, 'decision' => $this->settings->str($map, 'failure_policy', 'pending'), 'top_category' => 'none', 'max_score' => 0, 'scores' => [], 'live' => false];
        }

        $scores = is_array($eval['scores'] ?? null) ? $eval['scores'] : [];
        $topCategory = $this->minorsTriggered($scores) ? ModerationCategory::SEXUAL_MINORS->value : $this->topCategory($scores);
        $maxScore = $this->maxScore($scores);
        $decision = $this->decide($scores, $maxScore, $rejectThreshold, $reviewThreshold);

        return [
            'provider' => is_string($eval['provider'] ?? null) ? $eval['provider'] : $primary->value,
            'model' => is_string($eval['model'] ?? null) ? $eval['model'] : $model,
            'decision' => $decision->value, 'top_category' => $topCategory, 'max_score' => $maxScore, 'scores' => $scores, 'live' => true,
        ];
    }

    public function getSettings(): array
    {
        $map = $this->settings->getMap();
        $primary = AiProvider::tryFrom($this->settings->str($map, 'primary_provider', 'deepseek')) ?? AiProvider::DEEPSEEK;
        $model = $this->settings->str($map, 'model', $primary->defaultModel());
        $policy = AimoderationFailurePolicy::tryFrom($this->settings->str($map, 'failure_policy', 'pending')) ?? AimoderationFailurePolicy::PENDING;
        $mode = AimoderationExecutionMode::tryFrom($this->settings->str($map, 'execution_mode', 'sync')) ?? AimoderationExecutionMode::SYNC;
        $rejectThreshold = max(20, min(100, $this->settings->num($map, 'reject_threshold', 70)));
        $reviewThreshold = min($rejectThreshold, max(10, min(95, $this->settings->num($map, 'review_threshold', 45))));

        return [
            'enabled' => $this->settings->str($map, 'enabled', '1') === '1', 'primary_provider' => $primary->value,
            'fallback_provider' => $this->settings->str($map, 'fallback_provider', ''), 'model' => $model !== '' ? $model : $primary->defaultModel(),
            'reject_threshold' => $rejectThreshold, 'review_threshold' => $reviewThreshold, 'daily_cap' => max(10, $this->settings->num($map, 'daily_cap', 2000)),
            'timeout_seconds' => max(1, min(5, $this->settings->num($map, 'timeout_seconds', 3))), 'failure_policy' => $policy->value, 'execution_mode' => $mode->value,
        ];
    }

    public function updateSettings(UpdateAimoderationSettingsRequest $request): array
    {
        $primary = AiProvider::tryFrom($request->primary_provider) ?? AiProvider::DEEPSEEK;
        $fallback = AiProvider::tryFrom($request->fallback_provider);
        $policy = AimoderationFailurePolicy::tryFrom($request->failure_policy) ?? AimoderationFailurePolicy::PENDING;
        $mode = AimoderationExecutionMode::tryFrom($request->execution_mode) ?? AimoderationExecutionMode::SYNC;
        $model = trim($request->model) !== '' ? trim($request->model) : $primary->defaultModel();
        $rejectThreshold = max(20, min(100, $request->reject_threshold));
        $reviewThreshold = min($rejectThreshold, max(10, min(95, $request->review_threshold)));

        foreach ([
            'enabled' => $request->enabled === 1 ? '1' : '0', 'primary_provider' => $primary->value,
            'fallback_provider' => $fallback instanceof AiProvider ? $fallback->value : '', 'model' => substr($model, 0, 64),
            'reject_threshold' => (string) $rejectThreshold, 'review_threshold' => (string) $reviewThreshold,
            'daily_cap' => (string) max(10, $request->daily_cap), 'timeout_seconds' => (string) max(1, min(5, $request->timeout_seconds)),
            'failure_policy' => $policy->value, 'execution_mode' => $mode->value,
        ] as $key => $val) {
            $this->settings->upsert($key, $val);
        }

        return $this->getSettings();
    }

    public function listForAdmin(): array
    {
        $verdicts = [];
        foreach ($this->verdicts->findRecent(25) as $v) {
            if ($v instanceof AimoderationVerdict) {
                $verdicts[] = [
                    'id' => (int) ($v->id() ?? 0), 'provider' => $v->provider(), 'model' => $v->model(),
                    'decision' => $v->decision(), 'top_category' => $v->topCategory(),
                    'max_score' => $v->maxScore(), 'latency_ms' => $v->latencyMs(), 'created_at' => $v->createdAt(),
                ];
            }
        }

        return [
            'settings' => $this->getSettings(), 'key_statuses' => $this->client->keyStatusList(),
            'verdicts' => $verdicts, 'today_requests' => $this->usage->getTodayRequestCount(gmdate('Y-m-d')),
        ];
    }

    private function topCategory(array $scores): string
    {
        $top = ModerationCategory::SEXUAL->value;
        $max = 0;
        foreach (ModerationCategory::cases() as $category) {
            $val = $scores[$category->value] ?? 0;
            $score = is_int($val) ? $val : (is_string($val) ? (int) $val : 0);
            if ($score > $max) {
                $max = $score;
                $top = $category->value;
            }
        }

        return $top;
    }

    private function maxScore(array $scores): int
    {
        $max = 0;
        foreach (ModerationCategory::cases() as $category) {
            $val = $scores[$category->value] ?? 0;
            $max = max($max, is_int($val) ? $val : (is_string($val) ? (int) $val : 0));
        }

        return $max;
    }

    private function minorsTriggered(array $scores): bool
    {
        return (is_numeric($scores[ModerationCategory::SEXUAL_MINORS->value] ?? 0) ? (int) ($scores[ModerationCategory::SEXUAL_MINORS->value] ?? 0) : 0) >= self::SEXUAL_MINORS_CEILING;
    }

    private function decide(array $scores, int $maxScore, int $rejectThreshold, int $reviewThreshold): ScreeningDecision
    {
        return ($this->minorsTriggered($scores) || $maxScore >= $rejectThreshold) ? ScreeningDecision::REJECTED : ($maxScore >= $reviewThreshold ? ScreeningDecision::FLAGGED : ScreeningDecision::ALLOWED);
    }

    private function resultFromDecision(string $decisionRaw, string $topCategory, string $field, Locale $locale, ContentScreeningResult $current): ContentScreeningResult
    {
        $decision = ScreeningDecision::tryFrom($decisionRaw) ?? ScreeningDecision::ALLOWED;
        if ($decision === ScreeningDecision::REJECTED) {
            $catEnum = ModerationCategory::tryFrom($topCategory) ?? ModerationCategory::SEXUAL;
            $catLabel = $this->translator->get($catEnum->label(), [], $locale, AimoderationProvider::VENDOR_NAMESPACE);

            return ContentScreeningResult::rejected($field, AimoderationLang::ERROR_REJECTED->value, AimoderationProvider::VENDOR_NAMESPACE, ['category' => $catLabel], AimoderationProvider::VENDOR_NAMESPACE);
        }

        return $decision === ScreeningDecision::FLAGGED ? ContentScreeningResult::flagged($field, AimoderationProvider::VENDOR_NAMESPACE) : $current;
    }

    private function applyFailurePolicy(string $policyRaw, string $field, ContentScreeningResult $current): ContentScreeningResult
    {
        $policy = AimoderationFailurePolicy::tryFrom($policyRaw) ?? AimoderationFailurePolicy::PENDING;
        if ($policy === AimoderationFailurePolicy::REJECT) {
            return ContentScreeningResult::rejected($field, AimoderationLang::ERROR_REJECTED->value, AimoderationProvider::VENDOR_NAMESPACE, ['category' => 'policy'], AimoderationProvider::VENDOR_NAMESPACE);
        }

        return $policy === AimoderationFailurePolicy::PENDING ? ContentScreeningResult::flagged($field, AimoderationProvider::VENDOR_NAMESPACE) : $current;
    }
}
