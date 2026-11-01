<?php

declare(strict_types=1);

namespace Extensions\Seo\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Seo\Entities\SeoMetaRule;
use Extensions\Seo\Enums\SeoColumn;

final class SeoMetaRuleRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return SeoMetaRule::class;
    }

    public function findActiveRules(): array
    {
        $rows = $this->query()->where(SeoColumn::IS_ACTIVE, true)->findAll();

        return array_values(array_filter($rows->all(), static fn(mixed $r): bool => $r instanceof SeoMetaRule));
    }

    public function findByPath(string $path): ?SeoMetaRule
    {
        $cleanPath = '/' . ltrim($path, '/');
        $activeRules = $this->findActiveRules();

        foreach ($activeRules as $rule) {
            if (!$rule instanceof SeoMetaRule) {
                continue;
            }
            $pattern = $rule->pathPattern();
            if ($pattern === $cleanPath) {
                return $rule;
            }
            if (str_contains($pattern, '*')) {
                $regex = '#^' . str_replace('\*', '.*', preg_quote($pattern, '#')) . '$#i';
                if (preg_match($regex, $cleanPath) === 1) {
                    return $rule;
                }
            }
        }

        return null;
    }

    public function findById(int $id): ?SeoMetaRule
    {
        $rule = $this->find($id);

        return $rule instanceof SeoMetaRule ? $rule : null;
    }

    public function save(SeoMetaRule $rule): SeoMetaRule
    {
        $rule->save();

        return $rule;
    }

    public function deleteById(int $id): bool
    {
        $rule = $this->find($id);
        if (!$rule instanceof SeoMetaRule) {
            return false;
        }
        $rule->delete();

        return true;
    }
}
