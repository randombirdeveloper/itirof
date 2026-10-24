<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Contracts\CacheStoreInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CacheKey;
use App\Enums\LogChannel;
use App\Logging\LoggerFactory;

final class ThemeComponentRegistry implements ThemeComponentRegistryInterface
{
    private array $extensionComponents = [];
    private ?array $resolved = null;
    private string $resolvedSignature = '';

    public function __construct(
        private readonly ThemeManager $themes = new ThemeManager(),
        private readonly ?CacheStoreInterface $cache = null,
        private readonly ComponentManifestValidator $validator = new ComponentManifestValidator(),
        private readonly ?TranslatorInterface $translator = null,
        private readonly LoggerFactoryInterface $loggerFactory = new LoggerFactory(persistToFile: false),
    ) {}

    public function all(): array
    {
        $this->ensureResolved();

        return $this->resolved ?? [];
    }

    public function find(string $name): ?ComponentDefinition
    {
        $all = $this->all();
        $found = $all[$name] ?? null;

        return $found instanceof ComponentDefinition ? $found : null;
    }

    public function registerExtension(string $extensionNamespace, ComponentDefinition $definition, array $viewDirectories = []): void
    {
        $origin = $extensionNamespace !== '' ? $extensionNamespace : $definition->origin;
        $candidate = new ComponentDefinition(
            name: $definition->name,
            label: $definition->label,
            view: $definition->view,
            accepts: $definition->accepts,
            props: $definition->props,
            origin: $origin,
        );

        $validated = $this->validator->validateDefinition(
            $candidate,
            $viewDirectories,
            $this->translator,
            $this->extractValidAcceptNames($definition->accepts),
        );

        if (!isset($this->extensionComponents[$extensionNamespace]) || !is_array($this->extensionComponents[$extensionNamespace])) {
            $this->extensionComponents[$extensionNamespace] = [];
        }
        $this->extensionComponents[$extensionNamespace][$validated->name] = $validated;
        $this->rebuild();
    }

    public function removeByExtension(string $extensionNamespace): void
    {
        if (!isset($this->extensionComponents[$extensionNamespace])) {
            return;
        }
        unset($this->extensionComponents[$extensionNamespace]);
        $this->rebuild();
    }

    public function rebuild(): void
    {
        $resolved = $this->themes->activeComponents();

        foreach ($this->extensionComponents as $namespace => $definitions) {
            if (!is_string($namespace) || !is_array($definitions)) {
                continue;
            }
            foreach ($definitions as $definition) {
                if (!$definition instanceof ComponentDefinition) {
                    continue;
                }
                if (isset($resolved[$definition->name])) {
                    $existing = $resolved[$definition->name];
                    $winnerOrigin = $existing instanceof ComponentDefinition ? $existing->origin : 'theme';
                    $this->loggerFactory->channel(LogChannel::EXTENSION)->warning(
                        'Component name collision detected; higher-precedence component wins',
                        [
                            'component' => $definition->name,
                            'winner_origin' => $winnerOrigin,
                            'rejected_origin' => $namespace,
                        ],
                    );
                    continue;
                }
                $resolved[$definition->name] = $definition;
            }
        }

        $signature = $this->cacheIdentifier();
        $this->resolved = $resolved;
        $this->resolvedSignature = $signature;

        if ($this->cache !== null) {
            $serialized = [];
            foreach ($resolved as $name => $component) {
                if (is_string($name) && $component instanceof ComponentDefinition) {
                    $serialized[$name] = $component->toArray();
                }
            }
            $this->cache->setScoped(CacheKey::COMPONENTS, $signature, $serialized);
        }
    }

    public function cacheIdentifier(): string
    {
        $activeTheme = $this->themes->activeTheme();
        $themeSlug = $activeTheme !== '' ? $activeTheme : 'none';
        $hash = hash('sha256', $this->themes->activeChainSignature() . '|' . $this->extensionSignature());

        return $themeSlug . '.' . $hash;
    }

    private function ensureResolved(): void
    {
        $signature = $this->cacheIdentifier();
        if ($this->resolved !== null && $this->resolvedSignature === $signature) {
            return;
        }

        if ($this->resolved === null && $this->cache !== null) {
            $cached = $this->cache->getScoped(CacheKey::COMPONENTS, $signature);
            if (is_array($cached)) {
                $hydrated = [];
                foreach ($cached as $name => $raw) {
                    if (is_string($name) && is_array($raw)) {
                        $hydrated[$name] = ComponentDefinition::fromArray($raw);
                    }
                }
                $this->resolved = $hydrated;
                $this->resolvedSignature = $signature;

                return;
            }
        }

        $this->rebuild();
    }

    private function extensionSignature(): string
    {
        if ($this->extensionComponents === []) {
            return '';
        }

        $payload = [];
        foreach ($this->extensionComponents as $namespace => $definitions) {
            if (!is_string($namespace) || !is_array($definitions)) {
                continue;
            }
            foreach ($definitions as $definition) {
                if ($definition instanceof ComponentDefinition) {
                    $payload[$namespace][$definition->name] = $definition->toArray();
                }
            }
        }

        return hash('sha256', (string) json_encode($payload));
    }

    private function extractValidAcceptNames(array $accepts): array
    {
        $names = [];
        foreach ($accepts as $target) {
            if (is_string($target) && preg_match('/^[a-z][a-z0-9_-]{0,63}$/', $target) === 1) {
                $names[] = $target;
            }
        }

        return $names;
    }
}
