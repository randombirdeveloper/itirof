<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Services;

use App\Contracts\CacheStoreInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\CacheKey;
use App\Enums\Locale;
use App\Enums\LogChannel;
use App\Extensions\ComponentDefinition;
use App\Extensions\PropDefinition;
use App\Extensions\ThemeManager;
use Extensions\Pagebuilder\Enums\PagebuilderHook;
use Extensions\Pagebuilder\Enums\PagebuilderLang;
use Extensions\Pagebuilder\Repositories\LayoutRepository;
use Extensions\Pagebuilder\Repositories\LayoutVersionRepository;

final class LayoutRenderer
{
    private const string HTML_CACHE_PREFIX = 'pb_slot_html:';

    private array $loggedMissingComponents = [];

    public function __construct(
        private readonly LayoutRepository $layouts,
        private readonly LayoutVersionRepository $versions,
        private readonly ThemeComponentRegistryInterface $registry,
        private readonly ThemeManager $themes,
        private readonly ViewRendererInterface $view,
        private readonly TranslatorInterface $translator,
        private readonly CacheStoreInterface $cache,
        private readonly LoggerFactoryInterface $loggerFactory,
        private readonly ?HookDispatcherInterface $hooks = null,
    ) {}

    public function renderPublishedSlot(string $slot, ?Locale $locale = null, array $slotContext = []): string
    {
        $cleanSlot = trim($slot);
        if ($cleanSlot === '' || preg_match(LayoutService::SLOT_REGEX, $cleanSlot) !== 1) {
            return '';
        }

        $activeLocale = $locale ?? $this->translator->locale();
        $versionCacheKey = LayoutService::SLOT_VERSION_CACHE_PREFIX . $cleanSlot;
        $cachedVersionId = $this->cache->getScoped(CacheKey::VIEW, $versionCacheKey);

        if (is_int($cachedVersionId) && $cachedVersionId > 0) {
            $versionId = $cachedVersionId;
        } else {
            $layout = $this->layouts->findBySlot($cleanSlot);
            $versionId = $layout?->publishedVersionId() ?? 0;
            if ($versionId > 0) {
                $this->cache->setScoped(CacheKey::VIEW, $versionCacheKey, $versionId);
            }
        }

        if ($versionId <= 0) {
            return '';
        }

        $contextSuffix = $this->contextHash($slotContext);
        $signature = $this->registrySignature();
        $htmlCacheKey = self::HTML_CACHE_PREFIX . $cleanSlot . ':v' . $versionId . ':' . $activeLocale->value . ':' . $signature . $contextSuffix;
        $cachedHtml = $this->cache->getScoped(CacheKey::VIEW, $htmlCacheKey);
        if (is_string($cachedHtml)) {
            return $cachedHtml;
        }

        $version = $this->versions->findById($versionId);
        if ($version === null) {
            return '';
        }

        $tree = $this->decodeTreeJson($version->tree());
        $html = $this->renderTree($tree, $activeLocale, $slotContext);
        $this->cache->setScoped(CacheKey::VIEW, $htmlCacheKey, $html);

        return $html;
    }

    public function renderDraftLayout(int $layoutId, ?Locale $locale = null, array $slotContext = []): string
    {
        $layout = $this->layouts->findById($layoutId);
        if ($layout === null) {
            return '';
        }

        $tree = $this->decodeTreeJson($layout->draftTree());

        return $this->renderTree($tree, $locale ?? $this->translator->locale(), $slotContext);
    }

    public function renderTree(array $tree, ?Locale $locale = null, array $slotContext = []): string
    {
        $activeLocale = $locale ?? $this->translator->locale();

        return $this->renderNodeList($tree, $activeLocale, 1, $slotContext);
    }

    private function renderNodeList(array $nodes, Locale $locale, int $depth, array $slotContext): string
    {
        if ($depth > NodeTreeValidator::MAX_DEPTH) {
            return '';
        }

        $parts = [];
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            $rendered = $this->renderSingleNode($node, $locale, $depth, $slotContext);
            if ($rendered !== '') {
                $parts[] = $rendered;
            }
        }

        return implode('', $parts);
    }

    private function renderSingleNode(array $node, Locale $locale, int $depth, array $slotContext): string
    {
        $type = $node['type'] ?? null;
        if (!is_string($type) || $type === '') {
            return '';
        }

        $definition = $this->registry->find($type);
        if ($definition === null) {
            $this->logMissingComponentOnce($type, is_string($node['id'] ?? null) ? $node['id'] : '');

            return '';
        }

        $rawChildren = $node['children'] ?? [];
        $childrenHtml = '';
        if ($definition->accepts !== [] && is_array($rawChildren) && $rawChildren !== []) {
            $childrenHtml = $this->renderNodeList($rawChildren, $locale, $depth + 1, $slotContext);
        }

        $rawProps = is_array($node['props'] ?? null) ? $node['props'] : [];
        $resolvedProps = $this->resolvePropsForLocale($definition, $rawProps, $locale);
        $componentData = [];
        if ($this->hooks !== null) {
            $filtered = $this->hooks->filter(PagebuilderHook::COMPONENT_DATA->value, [], [
                'component' => $definition->name,
                'props' => $resolvedProps,
                'locale' => $locale->value,
                'slot_context' => $slotContext,
            ]);
            if (is_array($filtered)) {
                $componentData = $filtered;
            }
        }

        return $this->view->render($definition->view, [
            'node_id' => is_string($node['id'] ?? null) ? $node['id'] : '',
            'props' => $resolvedProps,
            'data' => $componentData,
            'locale' => $locale->value,
            'children' => new \Twig\Markup($childrenHtml, 'UTF-8'),
        ]);
    }

    private function resolvePropsForLocale(ComponentDefinition $definition, array $rawProps, Locale $locale): array
    {
        $resolved = [];
        foreach ($definition->props as $propDef) {
            if (!$propDef instanceof PropDefinition) {
                continue;
            }
            $value = $rawProps[$propDef->name] ?? $propDef->default;
            if ($propDef->translatable && is_array($value)) {
                $resolved[$propDef->name] = $this->resolveLocalizedScalar($value, $locale);
                continue;
            }
            $resolved[$propDef->name] = is_scalar($value) ? $value : ($propDef->default ?? '');
        }

        return $resolved;
    }

    private function resolveLocalizedScalar(array $translations, Locale $locale): string
    {
        $primary = $translations[$locale->value] ?? null;
        if (is_string($primary) && $primary !== '') {
            return $primary;
        }

        $fallback = $translations[Locale::EN->value] ?? null;
        if (is_string($fallback) && $fallback !== '') {
            return $fallback;
        }

        foreach ($translations as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }

    private function logMissingComponentOnce(string $type, string $nodeId): void
    {
        if (isset($this->loggedMissingComponents[$type])) {
            return;
        }
        $this->loggedMissingComponents[$type] = true;
        $this->loggerFactory->channel(LogChannel::EXTENSION)->warning(
            PagebuilderLang::LOG_MISSING_COMPONENT->value,
            ['component' => $type, 'node_id' => $nodeId],
        );
    }

    private function contextHash(array $slotContext): string
    {
        unset($slotContext['slot']);
        if ($slotContext === []) {
            return '';
        }

        return ':' . substr(hash('sha256', (string) json_encode($slotContext)), 0, 12);
    }

    private function registrySignature(): string
    {
        $entries = [$this->themes->activeChainSignature()];
        foreach ($this->registry->all() as $definition) {
            if ($definition instanceof ComponentDefinition) {
                $entries[] = $definition->name . ':' . $definition->origin . ':' . $definition->view;
            }
        }

        return substr(hash('sha256', implode('|', $entries)), 0, 16);
    }

    private function decodeTreeJson(string $json): array
    {
        $decoded = json_decode($json, true, 32);

        return json_last_error() === JSON_ERROR_NONE && is_array($decoded) && array_is_list($decoded) ? $decoded : [];
    }
}
