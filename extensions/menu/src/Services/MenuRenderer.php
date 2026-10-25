<?php

declare(strict_types=1);

namespace Extensions\Menu\Services;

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

        $menu = $this->menus->findBySlug($trimmedSlug);
        if ($menu === null || $menu->id() === null) {
            return '';
        }

        $orientationEnum = $orientation instanceof MenuOrientation
            ? $orientation
            : (MenuOrientation::tryFrom($orientation) ?? MenuOrientation::HORIZONTAL);
        $activeLocale = $locale ?? $this->translator->locale();

        $collection = $this->items->findByMenuIdWithTranslations($menu->id());
        $tree = $this->buildTree($collection, $activeLocale);

        return $this->view->render(self::VIEW_TEMPLATE, [
            'menu_slug' => $menu->slug(),
            'orientation' => $orientationEnum->value,
            'items' => $tree,
        ]);
    }

    public function buildTreeForSlug(string $slug, ?Locale $locale = null): array
    {
        $menu = $this->menus->findBySlug(trim($slug));
        if ($menu === null || $menu->id() === null) {
            return [];
        }

        $activeLocale = $locale ?? $this->translator->locale();
        $collection = $this->items->findByMenuIdWithTranslations($menu->id());

        return $this->buildTree($collection, $activeLocale);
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
