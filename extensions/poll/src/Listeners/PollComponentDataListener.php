<?php

declare(strict_types=1);

namespace Extensions\Poll\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Enums\Locale;
use App\Hooks\HookContext;
use Extensions\Poll\Enums\PollPageScope;
use Extensions\Poll\Services\PollService;

final readonly class PollComponentDataListener implements FilterListenerInterface
{
    public function __construct(
        private PollService $polls,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        $component = $context->get('component', '');
        if (!is_string($component) || !in_array($component, ['sidebar-poll-card', 'forum-poll-board'], true)) {
            return $value;
        }

        $props = $context->get('props', []);
        $props = is_array($props) ? $props : [];
        $slotContext = $context->get('slot_context', []);
        $slotContext = is_array($slotContext) ? $slotContext : [];
        $localeStr = $context->get('locale', Locale::EN->value);
        $locale = is_string($localeStr) ? (Locale::tryFrom($localeStr) ?? Locale::EN) : Locale::EN;

        $currentPage = is_string($slotContext['current_page'] ?? null) ? $slotContext['current_page'] : PollPageScope::ALL->value;
        $componentScope = is_string($props['page_scope'] ?? null) ? $props['page_scope'] : PollPageScope::ALL->value;

        if ($component === 'sidebar-poll-card') {
            $slug = is_string($props['poll_slug'] ?? null) ? $props['poll_slug'] : 'latest';
            $poll = $this->polls->getSidebarPoll($slug, $currentPage, $componentScope, $locale);

            return [
                'poll' => $poll,
                'show_results' => (bool) ($props['show_results'] ?? true),
            ];
        }

        $limit = is_int($props['limit'] ?? null) ? max(1, $props['limit']) : 4;

        return [
            'polls' => $this->polls->getForumPolls($limit, $currentPage, $componentScope, $locale),
        ];
    }
}
