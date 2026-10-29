<?php

declare(strict_types=1);

namespace Extensions\Menu\Services;

use App\Contracts\CacheStoreInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Entities\EntityCollection;
use App\Enums\Locale;
use Extensions\Menu\Entities\MenuItem;
use Extensions\Menu\Entities\MenuItemTranslation;
use Extensions\Menu\Enums\MenuOrientation;
use Extensions\Menu\Enums\MenuRelation;
use Extensions\Menu\Enums\MenuTargetType;
use Extensions\Menu\Repositories\MenuItemRepository;
use Extensions\Menu\Repositories\MenuRepository;
use Throwable;

final readonly class MenuRenderer
{
    public const string VIEW_TEMPLATE = 'components/menu.twig';

    public function __construct(
        private MenuRepository $menus,
        private MenuItemRepository $items,
        private MenuTargetValidator $targetValidator,
        private RouterInterface $router,
        private TranslatorInterface $translator,
        private ViewRendererInterface $view,
        private ?ErrorHandlerInterface $errorHandler = null,
        private ?CacheStoreInterface $cache = null,
    ) {}

    public function render(
        string $slug,
        MenuOrientation|string $orientation = MenuOrientation::HORIZONTAL,
        ?Locale $locale = null,
    ): string {
        $trimmedSlug = trim($slug);
        if ($trimmedSlug === '') {
            return '';
        }

        $orientationEnum = $orientation instanceof MenuOrientation
            ? $orientation
            : (MenuOrientation::tryFrom($orientation) ?? MenuOrientation::HORIZONTAL);
        $activeLocale = $locale ?? $this->translator->locale();
        $tree = $this->buildTreeForSlug($trimmedSlug, $activeLocale);

        if ($tree === []) {
            return '';
        }

        return $this->view->render(self::VIEW_TEMPLATE, [
            'menu_slug' => $trimmedSlug,
            'orientation' => $orientationEnum->value,
            'items' => $tree,
        ]);
    }

    public function buildTreeForSlug(string $slug, ?Locale $locale = null): array
    {
        $trimmedSlug = trim($slug);
        if ($trimmedSlug === '') {
            return [];
        }

        $activeLocale = $locale ?? $this->translator->locale();
        $cacheKey = 'menu_tree_' . $trimmedSlug . '_' . $activeLocale->value;

        if ($this->cache !== null) {
            $cached = $this->cache->get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $menu = $this->menus->findBySlug($trimmedSlug);
        if ($menu === null || $menu->id() === null) {
            return [];
        }

        $collection = $this->items->findByMenuIdWithTranslations($menu->id());
        $tree = $this->buildTree($collection, $activeLocale);

        if ($this->cache !== null && $tree !== []) {
            $this->cache->set($cacheKey, $tree, 3600);
        }

        return $tree;
    }

    public function clearTreeCache(?string $slug = null): void
    {
        if ($this->cache === null) {
            return;
        }

        $slugs = $slug !== null ? [$slug] : ['header-main', 'footer-nav', 'header-quick', 'sidebar-nav'];
        foreach ($slugs as $s) {
            foreach (Locale::cases() as $loc) {
                $this->cache->delete('menu_tree_' . $s . '_' . $loc->value);
            }
        }
    }

    public function buildSiteNavigationSchema(string $slug, ?Locale $locale = null): array
    {
        $tree = $this->buildTreeForSlug($slug, $locale);
        $elements = [];
        $position = 1;
        $this->flattenSiteNavigationElements($tree, $elements, $position);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'itemListElement' => $elements,
        ];
    }

    private function flattenSiteNavigationElements(array $items, array &$elements, int &$position): void
    {
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $url = is_string($item['url'] ?? null) ? $item['url'] : '';
            $name = is_string($item['label'] ?? null) ? $item['label'] : '';
            if ($url !== '' && $url !== '#' && $name !== '') {
                $elements[] = [
                    '@type' => 'SiteNavigationElement',
                    'position' => $position++,
                    'name' => $name,
                    'url' => $url,
                ];
            }
            $children = is_array($item['children'] ?? null) ? $item['children'] : [];
            if ($children !== []) {
                $this->flattenSiteNavigationElements($children, $elements, $position);
            }
        }
    }

    private function buildTree(EntityCollection $collection, Locale $locale): array
    {
        $byParent = [];
        foreach ($collection as $item) {
            if ($item instanceof MenuItem && $item->id() !== null) {
                $parentKey = $item->parentId() ?? 0;
                $byParent[$parentKey][] = $item;
            }
        }

        foreach ($byParent as $parentKey => $list) {
            usort(
                $list,
                static fn(MenuItem $a, MenuItem $b): int => $a->position() <=> $b->position() ?: (($a->id() ?? 0) <=> ($b->id() ?? 0)),
            );
            $byParent[$parentKey] = $list;
        }

        return $this->buildBranch(0, $byParent, $locale, 1);
    }

    private function buildBranch(int $parentKey, array $byParent, Locale $locale, int $depth): array
    {
        if ($depth > MenuTreeService::MAX_DEPTH) {
            return [];
        }

        $children = $byParent[$parentKey] ?? [];
        if (!is_array($children)) {
            return [];
        }

        $nodes = [];
        foreach ($children as $item) {
            if (!$item instanceof MenuItem || $item->id() === null) {
                continue;
            }
            $itemId = $item->id();
            $nodes[] = [
                'id' => $itemId,
                'label' => $this->resolveLabel($item, $locale),
                'url' => $this->resolveUrl($item, $locale),
                'rel' => $this->targetValidator->relAttributeFor($item->targetType()),
                'target_type' => $item->targetType()->value,
                'labels' => $this->labelsMap($item),
                'children' => $this->buildBranch($itemId, $byParent, $locale, $depth + 1),
            ];
        }

        return $nodes;
    }

    private function resolveLabel(MenuItem $item, Locale $locale): string
    {
        $labels = $this->labelsMap($item);
        $current = $labels[$locale->value] ?? null;
        if (is_string($current) && $current !== '') {
            return $current;
        }
        $fallback = $labels[Locale::EN->value] ?? null;
        if (is_string($fallback) && $fallback !== '') {
            return $fallback;
        }
        foreach ($labels as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return $item->targetValue();
    }

    private function labelsMap(MenuItem $item): array
    {
        $map = [];
        $translations = $item->relation(MenuRelation::TRANSLATIONS);
        if (is_iterable($translations)) {
            foreach ($translations as $tr) {
                if ($tr instanceof MenuItemTranslation) {
                    $map[$tr->localeCode()] = $tr->label();
                }
            }
        }

        return $map;
    }

    private function resolveUrl(MenuItem $item, Locale $locale): string
    {
        if ($item->targetType() === MenuTargetType::ROUTE) {
            try {
                return $this->router->url($item->targetValue(), [], $locale);
            } catch (Throwable $exception) {
                $this->errorHandler?->report($exception);

                return '#';
            }
        }

        return $item->targetValue();
    }
}
