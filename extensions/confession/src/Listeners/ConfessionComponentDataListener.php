<?php

declare(strict_types=1);

namespace Extensions\Confession\Listeners;

use App\Contracts\ErrorHandlerInterface;
use App\Contracts\FilterListenerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\Locale;
use App\Hooks\HookContext;
use BackedEnum;
use Extensions\Confession\ConfessionProvider;
use Extensions\Confession\Enums\AppealNotificationChannel;
use Extensions\Confession\Enums\AppealReason;
use Extensions\Confession\Enums\AppealRequestedAction;
use Extensions\Confession\Enums\AppealTargetType;
use Extensions\Confession\Enums\AppealUrgency;
use Extensions\Confession\Enums\ApplicantType;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Confession\Enums\StoryMood;
use Extensions\Confession\Services\AppealService;
use Extensions\Confession\Services\CommentService;
use Extensions\Confession\Services\ConfessionService;
use Extensions\Confession\Services\FaqService;
use Extensions\Confession\Services\SettingService;
use Extensions\Confession\Services\StoryService;
use Throwable;

final readonly class ConfessionComponentDataListener implements FilterListenerInterface
{
    public function __construct(
        private ConfessionService $confessions,
        private StoryService $stories,
        private CommentService $comments,
        private FaqService $faqs,
        private SettingService $settings,
        private TranslatorInterface $translator,
        private RouterInterface $router,
        private ?AppealService $appeals = null,
        private ?ErrorHandlerInterface $errorHandler = null,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        $data = is_array($value) ? $value : [];
        $component = $context->getString('component');
        $props = is_array($context->get('props')) ? $context->get('props') : [];
        $slotContext = is_array($context->get('slot_context')) ? $context->get('slot_context') : [];
        $localeStr = $context->getString('locale', Locale::EN->value);
        $locale = Locale::tryFrom($localeStr) ?? $this->translator->locale();

        try {
            return array_merge($data, $this->resolveForComponent($component, $props, $slotContext, $locale));
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);

            return $data;
        }
    }

    private function resolveForComponent(string $component, array $props, array $slotContext, Locale $locale): array
    {
        $activeCat = $this->strProp($slotContext, 'category', $this->strProp($props, 'category_slug', 'all'));
        $activeTag = $this->strProp($slotContext, 'tag', '');
        $activeSort = $this->strProp($slotContext, 'sort', 'latest');
        $activePage = $this->intProp($slotContext, 'page', 1);
        $trackingCode = $this->strProp($slotContext, 'tracking_code', '');

        return match ($component) {
            'editorial-hero' => [
                'settings' => $this->settings->all($locale),
            ],
            'story-stage' => [
                'stories' => $this->stories->getActiveStories($this->intProp($props, 'limit', 8), $locale),
            ],
            'confession-feed' => [
                'feed' => $this->confessions->getFeed(
                    $activeCat,
                    $this->intProp($props, 'per_page', 10),
                    $activePage,
                    $locale,
                    $activeTag !== '' ? $activeTag : null,
                    $activeSort,
                ),
                'categories' => $this->confessions->getCategoriesWithCounts($locale),
                'roles' => $this->confessions->getAuthorRoles($locale),
                'appeal_url' => $this->safeUrl(ConfessionRoute::APPEAL, [], $locale),
                'home_url' => $this->safeUrl(ConfessionRoute::HOME, [], $locale),
                'bookmarks_url' => $this->safeUrl(ConfessionRoute::BOOKMARKS, [], $locale),
                'active_category' => $activeCat,
                'active_tag' => $activeTag,
                'active_sort' => $activeSort,
            ],
            'confession-composer' => [
                'categories' => $this->confessions->getCategoriesWithCounts($locale),
                'roles' => $this->confessions->getAuthorRoles($locale),
                'story_moods' => $this->resolveEnumOptions(StoryMood::cases(), $locale),
                'confession_store_url' => $this->safeUrl(ConfessionRoute::ACTION_STORE, [], $locale),
                'submit_url' => $this->safeUrl(ConfessionRoute::SUBMIT, [], $locale),
            ],
            'faq-accordion' => [
                'items' => $this->faqs->getByGroup(
                    $this->strProp($props, 'group_key', 'home'),
                    $this->intProp($props, 'limit', 10),
                    $locale,
                ),
            ],
            'sidebar-categories' => [
                'categories' => $this->confessions->getCategoriesWithCounts($locale),
            ],
            'sidebar-tags' => [
                'tags' => $this->confessions->getTrendingTags($this->intProp($props, 'limit', 8)),
                'home_url' => $this->safeUrl(ConfessionRoute::HOME, [], $locale),
            ],
            'sidebar-popular' => [
                'periods' => $this->confessions->getPopularByAllPeriods($this->intProp($props, 'limit', 4), $locale),
            ],
            'sidebar-recent-comments' => [
                'comments' => $this->comments->getRecentForSidebar($this->intProp($props, 'limit', 4), $locale),
            ],
            'confession-detail-card', 'reputation-summary' => [
                'confession' => $this->resolveDetailConfession($slotContext, $locale),
                'appeal_url' => $this->safeUrl(ConfessionRoute::APPEAL, [], $locale),
            ],
            'comment-thread' => $this->resolveCommentThreadData($slotContext, $locale),
            'related-confessions' => $this->resolveRelatedData($props, $slotContext, $locale),
            'appeal-form' => [
                'reasons' => $this->resolveEnumOptions(AppealReason::cases(), $locale),
                'applicant_types' => $this->resolveEnumOptions(ApplicantType::cases(), $locale),
                'target_types' => $this->resolveEnumOptions(AppealTargetType::cases(), $locale),
                'urgency_levels' => $this->resolveEnumOptions(AppealUrgency::cases(), $locale),
                'requested_actions' => $this->resolveEnumOptions(AppealRequestedAction::cases(), $locale),
                'notification_channels' => $this->resolveEnumOptions(AppealNotificationChannel::cases(), $locale),
                'appeal_store_url' => $this->safeUrl(ConfessionRoute::ACTION_APPEAL, [], $locale),
                'appeal_page_url' => $this->safeUrl(ConfessionRoute::APPEAL, [], $locale),
                'appeal_status_url' => $this->safeUrl(ConfessionRoute::ACTION_APPEAL_STATUS, [], $locale),
                'lookup_tracking_code' => $trackingCode,
                'prefill_ref' => $this->strProp($slotContext, 'prefill_ref', ''),
                'appeal_fields' => $this->settings->appealFieldConfig($locale),
                'appeal_lookup' => ($trackingCode !== '' && $this->appeals !== null)
                    ? $this->appeals->findStatusByTrackingCode($trackingCode, $locale)
                    : null,
            ],
            'kvkk-data-matrix' => [
                'rows' => $this->faqs->getKvkkMatrixRows($locale),
            ],
            default => [],
        };
    }

    private function resolveDetailConfession(array $slotContext, Locale $locale): ?array
    {
        if (is_array($slotContext['confession'] ?? null)) {
            return $slotContext['confession'];
        }

        $slug = is_string($slotContext['slug'] ?? null) ? $slotContext['slug'] : '';
        if ($slug !== '') {
            return $this->confessions->findDetailBySlug($slug, $locale);
        }

        $feed = $this->confessions->getFeed('all', 1, 1, $locale);
        $items = is_array($feed['items'] ?? null) ? $feed['items'] : [];
        $first = $items[0] ?? null;

        return is_array($first) ? $first : null;
    }

    private function resolveCommentThreadData(array $slotContext, Locale $locale): array
    {
        $detail = $this->resolveDetailConfession($slotContext, $locale);
        $confessionId = is_array($detail) && is_int($detail['id'] ?? null) ? $detail['id'] : 0;
        $commentSort = $this->strProp($slotContext, 'comment_sort', 'oldest');

        return [
            'confession' => $detail,
            'comments' => $confessionId > 0 ? $this->comments->getThreadForConfession($confessionId, $commentSort) : [],
            'comment_sort' => $commentSort,
            'comment_store_url' => $confessionId > 0
                ? $this->safeUrl(ConfessionRoute::ACTION_COMMENT, ['id' => (string) $confessionId], $locale)
                : '#',
        ];
    }

    private function resolveRelatedData(array $props, array $slotContext, Locale $locale): array
    {
        $detail = $this->resolveDetailConfession($slotContext, $locale);
        $excludeId = is_array($detail) && is_int($detail['id'] ?? null) ? $detail['id'] : 0;
        $catId = is_array($detail) && is_int($detail['category_id'] ?? null) ? $detail['category_id'] : 0;

        return [
            'items' => $this->confessions->getRelated($excludeId, $catId, $this->intProp($props, 'limit', 3), $locale),
        ];
    }

    private function resolveEnumOptions(array $cases, Locale $locale): array
    {
        $options = [];
        foreach ($cases as $case) {
            if ($case instanceof BackedEnum && method_exists($case, 'label')) {
                $rawLabel = $case->label();
                $labelKey = is_string($rawLabel) ? $rawLabel : (string) $case->value;
                $options[] = [
                    'value' => (string) $case->value,
                    'label' => $this->translator->get($labelKey, [], $locale, ConfessionProvider::VENDOR_NAMESPACE),
                ];
            }
        }

        return $options;
    }

    private function safeUrl(ConfessionRoute $route, array $params, Locale $locale): string
    {
        try {
            return $this->router->url($route->value, $params, $locale);
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);

            return '#';
        }
    }

    private function intProp(array $props, string $key, int $default): int
    {
        $val = $props[$key] ?? null;
        if (is_int($val)) {
            return max(1, $val);
        }
        if (is_numeric($val)) {
            return max(1, (int) $val);
        }

        return $default;
    }

    private function strProp(array $props, string $key, string $default): string
    {
        $val = $props[$key] ?? null;

        return is_string($val) && $val !== '' ? $val : $default;
    }
}
