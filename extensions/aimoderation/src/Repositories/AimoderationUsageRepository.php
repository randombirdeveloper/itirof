<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Aimoderation\Entities\AimoderationUsage;
use Extensions\Aimoderation\Enums\AimoderationColumn;

final class AimoderationUsageRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return AimoderationUsage::class;
    }

    public function findByDateAndProvider(string $date, string $provider): ?AimoderationUsage
    {
        $entity = $this->query()
            ->where(AimoderationColumn::USAGE_DATE, $date)
            ->where(AimoderationColumn::PROVIDER, $provider)
            ->first();

        return $entity instanceof AimoderationUsage ? $entity : null;
    }

    public function getTodayRequestCount(string $date): int
    {
        $total = 0;
        foreach ($this->query()->where(AimoderationColumn::USAGE_DATE, $date)->findAll() as $entity) {
            if ($entity instanceof AimoderationUsage) {
                $total += $entity->requestCount();
            }
        }

        return $total;
    }

    public function incrementUsage(string $date, string $provider, string $outcome): AimoderationUsage
    {
        $result = $this->transaction(function () use ($date, $provider, $outcome): AimoderationUsage {
            $existing = $this->findByDateAndProvider($date, $provider);
            if (!$existing instanceof AimoderationUsage) {
                $created = new AimoderationUsage([
                    AimoderationColumn::USAGE_DATE->value => $date,
                    AimoderationColumn::PROVIDER->value => $provider,
                    AimoderationColumn::REQUEST_COUNT->value => 1,
                    AimoderationColumn::REJECTED_COUNT->value => $outcome === 'rejected' ? 1 : 0,
                    AimoderationColumn::FLAGGED_COUNT->value => $outcome === 'flagged' ? 1 : 0,
                    AimoderationColumn::ERROR_COUNT->value => $outcome === 'error' ? 1 : 0,
                    AimoderationColumn::VERSION->value => 1,
                ]);

                return $created->save();
            }

            $id = $existing->id();
            if ($id !== null) {
                $this->query()->where(AimoderationColumn::ID, $id)->increment(AimoderationColumn::REQUEST_COUNT, 1);
                $outcomeCol = match ($outcome) {
                    'rejected' => AimoderationColumn::REJECTED_COUNT,
                    'flagged' => AimoderationColumn::FLAGGED_COUNT,
                    'error' => AimoderationColumn::ERROR_COUNT,
                    default => null,
                };
                if ($outcomeCol !== null) {
                    $this->query()->where(AimoderationColumn::ID, $id)->increment($outcomeCol, 1);
                }
            }

            return $this->findByDateAndProvider($date, $provider) ?? $existing;
        });

        return $result instanceof AimoderationUsage ? $result : new AimoderationUsage();
    }
}
