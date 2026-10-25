<?php

declare(strict_types=1);

namespace Extensions\Ship\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Contracts\RouterInterface;
use App\Enums\Locale;
use App\Hooks\HookContext;
use App\Http\Routing\Router;
use Extensions\Ship\Enums\ShipPageScope;
use Extensions\Ship\Enums\ShipRoute;
use Extensions\Ship\Services\ShipService;

final readonly class ShipComponentDataListener implements FilterListenerInterface
{
    public function __construct(
        private ShipService $service = new ShipService(),
        private ?RouterInterface $router = new Router(),
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        $component = $context->get('component', '');
        if (!is_string($component) || !in_array($component, ['ship-board', 'sidebar-ship-card'], true)) {
            return $value;
        }

        $props = $context->get('props', []);
        $props = is_array($props) ? $props : [];
        $slotContext = $context->get('slot_context', []);
        $slotContext = is_array($slotContext) ? $slotContext : [];
        $localeStr = $context->get('locale', Locale::TR->value);
        $locale = is_string($localeStr) ? (Locale::tryFrom($localeStr) ?? Locale::TR) : Locale::TR;

        $currentPage = is_string($slotContext['current_page'] ?? null) ? $slotContext['current_page'] : ShipPageScope::ALL->value;
        $componentScope = is_string($props['page_scope'] ?? null) ? $props['page_scope'] : ShipPageScope::ALL->value;
        $limit = is_int($props['limit'] ?? null) ? max(1, $props['limit']) : ($component === 'sidebar-ship-card' ? 5 : 12);

        $indexUrl = '';
        $voteUrl = '';
        $createUrl = '';
        if ($this->router !== null) {
            $routes = $this->router->routes();
            if (isset($routes[ShipRoute::INDEX->value])) {
                $indexUrl = $this->router->url(ShipRoute::INDEX->value, [], $locale);
            }
            if (isset($routes[ShipRoute::VOTE->value])) {
                $voteUrl = $this->router->url(ShipRoute::VOTE->value, [], $locale);
            }
            if (isset($routes[ShipRoute::CREATE->value])) {
                $createUrl = $this->router->url(ShipRoute::CREATE->value, [], $locale);
            }
        }

        if ($component === 'sidebar-ship-card') {
            return [
                'ships' => $this->service->listForComponent($limit, $currentPage, $componentScope),
                'ship_index_url' => $indexUrl,
                'ship_vote_url' => $voteUrl,
            ];
        }

        $publicData = $this->service->listPublic($limit);

        return [
            'ships' => $this->service->listForComponent($limit, $currentPage, $componentScope),
            'male_options' => $publicData['male_options'] ?? [],
            'female_options' => $publicData['female_options'] ?? [],
            'ship_index_url' => $indexUrl,
            'ship_create_url' => $createUrl,
            'ship_vote_url' => $voteUrl,
        ];
    }
}
