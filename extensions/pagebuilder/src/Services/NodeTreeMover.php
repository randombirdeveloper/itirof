<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Services;

use App\Exceptions\ValidationException;
use Extensions\Pagebuilder\Enums\PagebuilderLang;

final readonly class NodeTreeMover
{
    public function __construct(
        private NodeTreeValidator $validator,
    ) {}

    public static function generateNodeId(): string
    {
        return 'n_' . bin2hex(random_bytes(6));
    }

    public function insertNode(
        array $tree,
        string $type,
        array $props = [],
        ?string $parentId = null,
        ?int $index = null,
        ?string $nodeId = null,
    ): array {
        $newNode = [
            'id' => $nodeId ?? self::generateNodeId(),
            'type' => $type,
            'props' => $this->validator->seedRequiredDefaults($type, $props),
            'children' => [],
        ];

        $normalizedParent = ($parentId !== null && $parentId !== '') ? $parentId : null;
        if ($normalizedParent === null) {
            $updated = $this->spliceIntoList($tree, $newNode, $index);
        } else {
            $inserted = false;
            $updated = $this->insertIntoParent($tree, $normalizedParent, $newNode, $index, $inserted);
            if (!$inserted) {
                throw new ValidationException(['parent_id' => [PagebuilderLang::ERROR_NOT_FOUND->value]]);
            }
        }

        return $this->validator->validateAndNormalizeTree($updated);
    }

    public function updateNodeProps(array $tree, string $nodeId, array $props): array
    {
        $found = false;
        $updated = $this->replacePropsRecursive($tree, $nodeId, $props, $found);
        if (!$found) {
            throw new ValidationException(['node_id' => [PagebuilderLang::ERROR_NOT_FOUND->value]]);
        }

        return $this->validator->validateAndNormalizeTree($updated);
    }

    public function moveNode(array $tree, string $nodeId, ?string $targetParentId, int $targetIndex): array
    {
        $normalizedParent = ($targetParentId !== null && $targetParentId !== '') ? $targetParentId : null;
        $extracted = null;
        $withoutNode = $this->extractNodeRecursive($tree, $nodeId, $extracted);
        if (!is_array($extracted)) {
            throw new ValidationException(['node_id' => [PagebuilderLang::ERROR_NOT_FOUND->value]]);
        }

        if ($normalizedParent !== null && $this->containsNodeId([$extracted], $normalizedParent)) {
            throw new ValidationException(['parent_id' => [PagebuilderLang::ERROR_CYCLE->value]]);
        }

        if ($normalizedParent === null) {
            $updated = $this->spliceIntoList($withoutNode, $extracted, $targetIndex);
        } else {
            $inserted = false;
            $updated = $this->insertIntoParent($withoutNode, $normalizedParent, $extracted, $targetIndex, $inserted);
            if (!$inserted) {
                throw new ValidationException(['parent_id' => [PagebuilderLang::ERROR_NOT_FOUND->value]]);
            }
        }

        return $this->validator->validateAndNormalizeTree($updated);
    }

    public function deleteNode(array $tree, string $nodeId): array
    {
        $extracted = null;
        $updated = $this->extractNodeRecursive($tree, $nodeId, $extracted);
        if (!is_array($extracted)) {
            throw new ValidationException(['node_id' => [PagebuilderLang::ERROR_NOT_FOUND->value]]);
        }

        return $this->validator->validateAndNormalizeTree($updated);
    }

    public function duplicateSubtree(array $tree, string $nodeId): array
    {
        $duplicated = false;
        $updated = $this->duplicateRecursive($tree, $nodeId, $duplicated);
        if (!$duplicated) {
            throw new ValidationException(['node_id' => [PagebuilderLang::ERROR_NOT_FOUND->value]]);
        }

        return $this->validator->validateAndNormalizeTree($updated);
    }

    public function findNodeById(array $nodes, string $targetId): ?array
    {
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            if (($node['id'] ?? null) === $targetId) {
                return $node;
            }
            $children = is_array($node['children'] ?? null) ? $node['children'] : [];
            $found = $this->findNodeById($children, $targetId);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    public function collectContainerNodes(array $nodes, array $paletteByName): array
    {
        $containers = [];
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            $id = is_string($node['id'] ?? null) ? $node['id'] : '';
            $type = is_string($node['type'] ?? null) ? $node['type'] : '';
            $children = is_array($node['children'] ?? null) ? $node['children'] : [];
            $compDef = $type !== '' && is_array($paletteByName[$type] ?? null) ? $paletteByName[$type] : null;
            $accepts = is_array($compDef['accepts'] ?? null) ? $compDef['accepts'] : [];
            if ($id !== '' && ($accepts !== [] || $children !== [])) {
                $label = is_string($compDef['label'] ?? null) && $compDef['label'] !== '' ? $compDef['label'] : $type;
                $containers[] = ['id' => $id, 'type' => $type, 'label' => $label];
            }
            if ($children !== []) {
                $containers = array_merge($containers, $this->collectContainerNodes($children, $paletteByName));
            }
        }

        return $containers;
    }

    private function spliceIntoList(array $list, array $node, ?int $index): array
    {
        $values = array_values($list);
        $count = count($values);
        $pos = $index === null ? $count : max(0, min($count, $index));
        array_splice($values, $pos, 0, [$node]);

        return $values;
    }

    private function insertIntoParent(
        array $nodes,
        string $parentId,
        array $newNode,
        ?int $index,
        bool &$inserted,
    ): array {
        $result = [];
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            $children = is_array($node['children'] ?? null) ? $node['children'] : [];
            if (($node['id'] ?? null) === $parentId) {
                $node['children'] = $this->spliceIntoList($children, $newNode, $index);
                $inserted = true;
            } else {
                $node['children'] = $this->insertIntoParent($children, $parentId, $newNode, $index, $inserted);
            }
            $result[] = $node;
        }

        return $result;
    }

    private function replacePropsRecursive(array $nodes, string $nodeId, array $props, bool &$found): array
    {
        $result = [];
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            $children = is_array($node['children'] ?? null) ? $node['children'] : [];
            if (($node['id'] ?? null) === $nodeId) {
                $node['props'] = $props;
                $found = true;
            } else {
                $node['children'] = $this->replacePropsRecursive($children, $nodeId, $props, $found);
            }
            $result[] = $node;
        }

        return $result;
    }

    private function extractNodeRecursive(array $nodes, string $nodeId, ?array &$extracted): array
    {
        $result = [];
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            if (($node['id'] ?? null) === $nodeId) {
                $extracted = $node;
                continue;
            }
            $children = is_array($node['children'] ?? null) ? $node['children'] : [];
            $node['children'] = $this->extractNodeRecursive($children, $nodeId, $extracted);
            $result[] = $node;
        }

        return $result;
    }

    private function duplicateRecursive(array $nodes, string $nodeId, bool &$duplicated): array
    {
        $result = [];
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            $children = is_array($node['children'] ?? null) ? $node['children'] : [];
            if (($node['id'] ?? null) === $nodeId) {
                $result[] = $node;
                $result[] = $this->reidSubtree($node);
                $duplicated = true;
            } else {
                $node['children'] = $this->duplicateRecursive($children, $nodeId, $duplicated);
                $result[] = $node;
            }
        }

        return $result;
    }

    private function reidSubtree(array $node): array
    {
        $children = is_array($node['children'] ?? null) ? $node['children'] : [];
        $clonedChildren = [];
        foreach ($children as $child) {
            if (is_array($child)) {
                $clonedChildren[] = $this->reidSubtree($child);
            }
        }

        $node['id'] = self::generateNodeId();
        $node['children'] = $clonedChildren;

        return $node;
    }

    private function containsNodeId(array $nodes, string $targetId): bool
    {
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            if (($node['id'] ?? null) === $targetId) {
                return true;
            }
            $children = is_array($node['children'] ?? null) ? $node['children'] : [];
            if ($this->containsNodeId($children, $targetId)) {
                return true;
            }
        }

        return false;
    }
}
