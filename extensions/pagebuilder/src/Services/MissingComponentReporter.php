<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Services;

use App\Contracts\ThemeComponentRegistryInterface;

final readonly class MissingComponentReporter
{
    public function __construct(
        private ThemeComponentRegistryInterface $registry,
    ) {}

    public function findMissingNodes(array $tree): array
    {
        $missing = [];
        $this->collectMissing($tree, 1, $missing);

        return $missing;
    }

    public function missingComponentTypes(array $tree): array
    {
        $types = [];
        foreach ($this->findMissingNodes($tree) as $entry) {
            if (is_array($entry) && is_string($entry['type'] ?? null) && !in_array($entry['type'], $types, true)) {
                $types[] = $entry['type'];
            }
        }

        return $types;
    }

    private function collectMissing(array $nodes, int $depth, array &$missing): void
    {
        if ($depth > NodeTreeValidator::MAX_DEPTH) {
            return;
        }

        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }

            $id = is_string($node['id'] ?? null) ? $node['id'] : '';
            $type = is_string($node['type'] ?? null) ? $node['type'] : '';

            if ($type !== '' && $this->registry->find($type) === null) {
                $missing[] = [
                    'id' => $id,
                    'type' => $type,
                ];
            }

            $children = $node['children'] ?? [];
            if (is_array($children) && $children !== []) {
                $this->collectMissing($children, $depth + 1, $missing);
            }
        }
    }
}
