<?php

declare(strict_types=1);

namespace Extensions\Announcement\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Enums\Locale;
use App\Hooks\HookContext;
use Extensions\Announcement\Enums\AnnouncementPageScope;
use Extensions\Announcement\Services\AnnouncementService;

final readonly class AnnouncementComponentDataListener implements FilterListenerInterface
{
    public function __construct(
        private AnnouncementService $announcements = new AnnouncementService(),
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        $component = $context->get('component', '');
        if (!is_string($component) || !in_array($component, ['announcement-banner', 'sidebar-announcement-card'], true)) {
            return $value;
        }

        $props = $context->get('props', []);
        $props = is_array($props) ? $props : [];
        $slotContext = $context->get('slot_context', []);
        $slotContext = is_array($slotContext) ? $slotContext : [];
        $localeStr = $context->get('locale', Locale::TR->value);
        $locale = is_string($localeStr) ? (Locale::tryFrom($localeStr) ?? Locale::TR) : Locale::TR;

        $currentPage = is_string($slotContext['current_page'] ?? null) ? $slotContext['current_page'] : AnnouncementPageScope::ALL->value;
        $componentScope = is_string($props['page_scope'] ?? null) ? $props['page_scope'] : AnnouncementPageScope::ALL->value;

        if ($component === 'announcement-banner') {
            $slug = is_string($props['announcement_slug'] ?? null) ? $props['announcement_slug'] : 'latest';
            $limit = is_int($props['limit'] ?? null) ? max(1, min(5, $props['limit'])) : 2;

            return [
                'announcements' => $this->announcements->listBannerAnnouncements($locale, $slug, $currentPage, $componentScope, $limit),
            ];
        }

        $limit = is_int($props['limit'] ?? null) ? max(1, min(6, $props['limit'])) : 3;

        return [
            'announcements' => $this->announcements->listSidebarAnnouncements($locale, $currentPage, $componentScope, $limit),
        ];
    }
}
