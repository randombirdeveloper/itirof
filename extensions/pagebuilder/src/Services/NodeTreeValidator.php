<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Services;

use App\Contracts\ThemeComponentRegistryInterface;
use App\Enums\Locale;
use App\Enums\PropType;
use App\Exceptions\ValidationException;
use App\Extensions\ComponentDefinition;
use App\Extensions\PropDefinition;
use Extensions\Pagebuilder\Enums\PagebuilderLang;

final readonly class NodeTreeValidator
{
    public const int MAX_BYTES = 524288;
    public const int MAX_NODES = 300;
    public const int MAX_DEPTH = 8;
    public const string NODE_ID_REGEX = '/^n_[a-f0-9]{12}$/';
    private const array NODE_KEYS = ['id', 'type', 'props', 'children'];

    private PropValueCoercer $coercer;

    public function __construct(
        private ThemeComponentRegistryInterface $registry,
        ?PropValueCoercer $coercer = null,
    ) {
        $this->coercer = $coercer ?? new PropValueCoercer($this->registry);
    }

    public function seedRequiredDefaults(string $type, array $props): array
    {
        $definition = $this->registry->find($type);
        if (!$definition instanceof ComponentDefinition) {
            return $props;
        }
        $fallbackLabel = ucwords(str_replace(['-', '_'], ' ', $definition->name));
        foreach ($definition->props as $propDef) {
            if (!$propDef instanceof PropDefinition || !$propDef->required) {
                continue;
            }
            $current = $props[$propDef->name] ?? null;
            if ($propDef->translatable) {
                $hasNonEmpty = false;
                if (is_array($current)) {
                    foreach ($current as $val) {
                        if (is_scalar($val) && trim((string) $val) !== '') {
                            $hasNonEmpty = true;
                            break;
                        }
                    }
                }
                if (!$hasNonEmpty) {
                    $seed = $propDef->type === PropType::URL ? '/' : $fallbackLabel;
                    $props[$propDef->name] = [
                        Locale::EN->value => $seed,
                        Locale::TR->value => $seed,
                    ];
                }
                continue;
            }
            if ($current === null || (is_string($current) && trim($current) === '')) {
                if ($propDef->default !== null) {
                    $props[$propDef->name] = $propDef->default;
                } elseif ($propDef->type === PropType::CHOICE && $propDef->source !== null) {
                    $choices = $this->registry->optionsFor($propDef->source);
                    $firstKey = array_key_first($choices);
                    if ($firstKey !== null) {
                        $props[$propDef->name] = (string) $firstKey;
                    }
                } elseif ($propDef->type === PropType::ENUM && isset($propDef->options[0]) && is_scalar($propDef->options[0])) {
                    $props[$propDef->name] = (string) $propDef->options[0];
                } elseif ($propDef->type === PropType::URL) {
                    $props[$propDef->name] = '/';
                } elseif ($propDef->type === PropType::INT) {
                    $props[$propDef->name] = 0;
                } elseif ($propDef->type === PropType::BOOL) {
                    $props[$propDef->name] = false;
                } else {
                    $props[$propDef->name] = $fallbackLabel;
                }
            }
        }

        return $props;
    }

    public function validateAndNormalizeJson(string $rawJson): array
    {
        if (strlen($rawJson) > self::MAX_BYTES) {
            throw new ValidationException(['tree' => [PagebuilderLang::ERROR_TREE_TOO_LARGE->value]]);
        }

        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded) || !array_is_list($decoded)) {
            throw new ValidationException(['tree' => [PagebuilderLang::ERROR_INVALID_NODE->value]]);
        }

        return $this->validateAndNormalizeTree($decoded);
    }

    public function validateAndNormalizeTree(array $tree): array
    {
        $encoded = json_encode($tree, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($encoded) || strlen($encoded) > self::MAX_BYTES) {
            throw new ValidationException(['tree' => [PagebuilderLang::ERROR_TREE_TOO_LARGE->value]]);
        }
        if (!array_is_list($tree)) {
            throw new ValidationException(['tree' => [PagebuilderLang::ERROR_INVALID_NODE->value]]);
        }

        $seenIds = [];
        $nodeCount = 0;

        return $this->validateNodeList($tree, 1, null, $seenIds, $nodeCount);
    }

    private function validateNodeList(
        array $nodes,
        int $depth,
        ?ComponentDefinition $parent,
        array &$seenIds,
        int &$nodeCount,
    ): array {
        if ($nodes !== [] && $depth > self::MAX_DEPTH) {
            throw new ValidationException(['tree' => [PagebuilderLang::ERROR_MAX_DEPTH->value]]);
        }

        $normalized = [];
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                throw new ValidationException(['tree' => [PagebuilderLang::ERROR_INVALID_NODE->value]]);
            }
            $normalized[] = $this->validateSingleNode($node, $depth, $parent, $seenIds, $nodeCount);
        }

        return $normalized;
    }

    private function validateSingleNode(
        array $node,
        int $depth,
        ?ComponentDefinition $parent,
        array &$seenIds,
        int &$nodeCount,
    ): array {
        ++$nodeCount;
        if ($nodeCount > self::MAX_NODES) {
            throw new ValidationException(['tree' => [PagebuilderLang::ERROR_TOO_MANY_NODES->value]]);
        }

        foreach (array_keys($node) as $key) {
            if (!is_string($key) || !in_array($key, self::NODE_KEYS, true)) {
                throw new ValidationException(['tree' => [PagebuilderLang::ERROR_INVALID_NODE->value]]);
            }
        }

        $id = $node['id'] ?? null;
        if (!is_string($id) || preg_match(self::NODE_ID_REGEX, $id) !== 1) {
            throw new ValidationException(['id' => [PagebuilderLang::ERROR_INVALID_NODE->value]]);
        }
        if (isset($seenIds[$id])) {
            throw new ValidationException(['id' => [PagebuilderLang::ERROR_DUPLICATE_NODE_ID->value]]);
        }
        $seenIds[$id] = true;

        $type = $node['type'] ?? null;
        if (!is_string($type) || $type === '') {
            throw new ValidationException(['type' => [PagebuilderLang::ERROR_UNKNOWN_COMPONENT->value]]);
        }
        $definition = $this->registry->find($type);
        if ($definition === null) {
            throw new ValidationException(['type' => [PagebuilderLang::ERROR_UNKNOWN_COMPONENT->value]]);
        }

        $this->assertAcceptedByParent($parent, $type);

        $rawProps = $node['props'] ?? [];
        $rawChildren = $node['children'] ?? [];
        if (!is_array($rawProps) || !is_array($rawChildren) || !array_is_list($rawChildren)) {
            throw new ValidationException(['tree' => [PagebuilderLang::ERROR_INVALID_NODE->value]]);
        }

        return [
            'id' => $id,
            'type' => $type,
            'props' => $this->coercer->validateNodeProps($definition, $rawProps),
            'children' => $this->validateNodeList($rawChildren, $depth + 1, $definition, $seenIds, $nodeCount),
        ];
    }

    private function assertAcceptedByParent(?ComponentDefinition $parent, string $childType): void
    {
        if ($parent === null) {
            return;
        }
        if (!in_array('*', $parent->accepts, true) && !in_array($childType, $parent->accepts, true)) {
            throw new ValidationException(['children' => [PagebuilderLang::ERROR_CHILD_NOT_ACCEPTED->value]]);
        }
    }
}
