<?php

declare(strict_types=1);

namespace App\View\Admin;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\AdminSidebarRendererInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\AdminNavGroup;
use App\Enums\AdminSidebarState;
use App\Enums\LangKey;
use App\Enums\SessionKey;
use App\Enums\ViewName;
use App\Extensions\AdminNavigationRegistry;
use App\Extensions\AdminNavItem;
use App\Http\Routing\Router;
use App\I18n\Translator;
use App\View\TwigRenderer;
use Throwable;

final readonly class AdminSidebarRenderer implements AdminSidebarRendererInterface
{
    public function __construct(
        private AdminNavigationRegistryInterface $navigation = new AdminNavigationRegistry(),
        private RouterInterface $router = new Router(),
        private TranslatorInterface $translator = new Translator(),
        private TwigRenderer $twig = new TwigRenderer(),
        private ?AuthorizerInterface $authorizer = null,
        private ?SessionInterface $session = null,
    ) {}

    public function buildContext(
        string $activePageName = '',
        string $sidebarState = AdminSidebarState::EXPANDED->value,
        ?int $userId = null,
    ): array {
        $resolvedState = AdminSidebarState::tryFrom($sidebarState) ?? AdminSidebarState::EXPANDED;
        $effectiveUserId = $userId ?? $this->sessionUserId();

        $grouped = [];
        foreach (AdminNavGroup::cases() as $group) {
            $grouped[$group->value] = [
                'key' => $group->value,
                'label' => $this->translator->get($group->label()),
                'icon' => $group->icon(),
                'has_active' => false,
                'items' => [],
            ];
        }

        $anyGroupActive = false;
        foreach ($this->navigation->all() as $item) {
            if (!$item instanceof AdminNavItem) {
                continue;
            }
            $built = $this->buildItem($item, $activePageName, $effectiveUserId);
            if ($built === null) {
                continue;
            }
            if (($built['active'] ?? false) === true) {
                $grouped[$item->group->value]['has_active'] = true;
                $anyGroupActive = true;
            }
            $grouped[$item->group->value]['items'][] = $built;
        }

        if (!$anyGroupActive) {
            $grouped[AdminNavGroup::OVERVIEW->value]['has_active'] = true;
        }

        $nonEmptyGroups = array_values(array_filter(
            $grouped,
            static fn(array $g): bool => $g['items'] !== [],
        ));

        $states = [];
        foreach (AdminSidebarState::cases() as $stateCase) {
            $states[] = [
                'value' => $stateCase->value,
                'label' => $this->translator->get($stateCase->label()),
                'active' => $stateCase === $resolvedState,
            ];
        }

        return [
            'active_page_name' => $activePageName,
            'sidebar_state' => $resolvedState->value,
            'sidebar_states' => $states,
            'sidebar_toggle_label' => $this->translator->get(LangKey::ADMIN_SIDEBAR_TOGGLE),
            'groups' => $nonEmptyGroups,
        ];
    }

    public function render(
        string $activePageName = '',
        string $sidebarState = AdminSidebarState::EXPANDED->value,
        ?int $userId = null,
    ): string {
        return $this->twig->render(
            ViewName::ADMIN_SIDEBAR,
            $this->buildContext($activePageName, $sidebarState, $userId),
        );
    }

    private function buildItem(AdminNavItem $item, string $activePageName, int $userId): ?array
    {
        if (!$this->isAllowed($item->resolvedPermission, $userId)) {
            return null;
        }

        $children = [];
        $hasActiveChild = false;
        foreach ($item->children as $child) {
            if (!$child instanceof AdminNavItem) {
                continue;
            }
            $builtChild = $this->buildItem($child, $activePageName, $userId);
            if ($builtChild !== null) {
                if (($builtChild['active'] ?? false) === true) {
                    $hasActiveChild = true;
                }
                $children[] = $builtChild;
            }
        }

        $isActive = ($activePageName !== '' && $item->resolvedPageName === $activePageName) || $hasActiveChild;

        return [
            'key' => $item->key,
            'page_name' => $item->resolvedPageName,
            'route_name' => $item->resolvedRouteName,
            'url' => $this->resolveUrl($item->resolvedRouteName),
            'label' => $this->translator->get($item->resolvedLabelKey, [], null, $item->translationNamespace ?? 'core'),
            'icon_class' => $item->iconClass,
            'active' => $isActive,
            'has_active_child' => $hasActiveChild,
            'badge_text' => $item->badgeText,
            'children' => $children,
        ];
    }

    private function isAllowed(?string $permission, int $userId): bool
    {
        if ($permission === null || $permission === '') {
            return true;
        }
        if ($this->authorizer === null || $userId <= 0) {
            return false;
        }

        return $this->authorizer->can($userId, $permission);
    }

    private function resolveUrl(string $routeName): string
    {
        try {
            return $this->router->url($routeName, [], $this->translator->locale());
        } catch (Throwable) {
            return '#';
        }
    }

    private function sessionUserId(): int
    {
        if ($this->session === null) {
            return 0;
        }
        $raw = $this->session->get(SessionKey::USER_ID, 0);

        return is_numeric($raw) ? (int) $raw : 0;
    }
}
