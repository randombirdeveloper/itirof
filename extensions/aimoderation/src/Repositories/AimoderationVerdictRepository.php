<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Aimoderation\Entities\AimoderationVerdict;
use Extensions\Aimoderation\Enums\AimoderationColumn;

final class AimoderationVerdictRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return AimoderationVerdict::class;
    }

    public function findByHashAndProvider(string $contentHash, string $provider): ?AimoderationVerdict
    {
        $entity = $this->query()
            ->where(AimoderationColumn::CONTENT_HASH, $contentHash)
            ->where(AimoderationColumn::PROVIDER, $provider)
            ->first();

        return $entity instanceof AimoderationVerdict ? $entity : null;
    }

    public function upsertVerdict(
        string $contentHash,
        string $provider,
        string $model,
        string $decision,
        string $topCategory,
        int $maxScore,
        array $scores,
        int $latencyMs,
    ): AimoderationVerdict {
        $scoresJson = json_encode($scores, JSON_UNESCAPED_UNICODE) ?: '{}';
        $existing = $this->findByHashAndProvider($contentHash, $provider);
        if ($existing instanceof AimoderationVerdict) {
            $existing->fill([
                AimoderationColumn::MODEL->value => substr($model, 0, 64),
                AimoderationColumn::DECISION->value => substr($decision, 0, 16),
                AimoderationColumn::TOP_CATEGORY->value => substr($topCategory, 0, 32),
                AimoderationColumn::MAX_SCORE->value => $maxScore,
                AimoderationColumn::SCORES_JSON->value => $scoresJson,
                AimoderationColumn::LATENCY_MS->value => max(0, $latencyMs),
            ]);

            return $existing->save();
        }

        $verdict = new AimoderationVerdict([
            AimoderationColumn::CONTENT_HASH->value => substr($contentHash, 0, 64),
            AimoderationColumn::PROVIDER->value => substr($provider, 0, 32),
            AimoderationColumn::MODEL->value => substr($model, 0, 64),
            AimoderationColumn::DECISION->value => substr($decision, 0, 16),
            AimoderationColumn::TOP_CATEGORY->value => substr($topCategory, 0, 32),
            AimoderationColumn::MAX_SCORE->value => $maxScore,
            AimoderationColumn::SCORES_JSON->value => $scoresJson,
            AimoderationColumn::LATENCY_MS->value => max(0, $latencyMs),
            AimoderationColumn::VERSION->value => 1,
        ]);

        return $verdict->save();
    }

    public function findRecent(int $limit = 30): EntityCollection
    {
        return $this->query()
            ->orderBy(AimoderationColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function overrideDecision(int $id, string $decision): ?AimoderationVerdict
    {
        $entity = $this->query()->find($id);
        if (!$entity instanceof AimoderationVerdict) {
            return null;
        }
        $entity->fill([AimoderationColumn::DECISION->value => substr($decision, 0, 16)]);

        return $entity->save();
    }
}
