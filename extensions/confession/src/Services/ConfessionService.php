<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\ContentScreenerInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\SluggerInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\ContentScreeningSubject;
use App\Entities\EntityCollection;
use App\Enums\Locale;
use App\Enums\SecurityEvent;
use App\Exceptions\ValidationException;
use Extensions\Confession\ConfessionProvider;
use Extensions\Confession\DTO\Request\CreateConfessionRequest;
use Extensions\Confession\Entities\AuthorRole;
use Extensions\Confession\Entities\Category;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Entities\Tag;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionIcon;
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Enums\ConfessionRelation;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Confession\Enums\ConfessionSort;
use Extensions\Confession\Enums\ConfessionStatus;
use Extensions\Confession\Enums\PopularPeriod;
use Extensions\Confession\Enums\StoryMood;
use Extensions\Confession\Repositories\AuthorRoleRepository;
use Extensions\Confession\Repositories\CategoryRepository;
use Extensions\Confession\Repositories\ConfessionRepository;
use Extensions\Confession\Repositories\TagRepository;
use Throwable;

final readonly class ConfessionService
{
    public const string HOOK_CONFESSION_CREATED = 'confession.created';

    public function __construct(
        private ConfessionRepository $confessions,
        private CategoryRepository $categories,
        private AuthorRoleRepository $roles,
        private TagRepository $tags,
        private SanitizerInterface $sanitizer,
        private SluggerInterface $slugger,
        private RouterInterface $router,
        private TranslatorInterface $translator,
        private AuditLoggerInterface $audit,
        private ?SettingService $settings = null,
        private ?ErrorHandlerInterface $errorHandler = null,
        private ?HookDispatcherInterface $hooks = null,
        private ?ContentScreenerInterface $screener = null,
    ) {}

    public function getFeed(?string $categorySlug = null, int $limit = 10, int $page = 1, ?Locale $locale = null, ?string $tagSlug = null, ?string $sort = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $cleanCat = is_string($categorySlug) && $categorySlug !== '' ? $categorySlug : 'all';
        $categoryId = $cleanCat !== 'all' ? $this->categories->findBySlug($cleanCat)?->id() : null;
        $cleanTag = is_string($tagSlug) ? trim($tagSlug, "# \t\n\r\0\x0B") : '';
        $sortEnum = ConfessionSort::tryFrom(strtolower(trim((string) $sort))) ?? ConfessionSort::LATEST;
        $tagIds = null;
        if ($cleanTag !== '') {
            $sluggedTag = $this->slugger->slugify($cleanTag);
            $tag = $this->tags->findBySlug($sluggedTag) ?? $this->tags->findBySlug($cleanTag);
            $byTag = $tag?->id() !== null ? $this->tags->findConfessionIdsByTagId($tag->id()) : [];
            $byKeyword = $this->confessions->findMatchingKeywordIds($cleanTag, $sluggedTag);
            $tagIds = array_values(array_unique(array_filter(array_merge($byTag, $byKeyword), 'is_int')));
        }

        $paginated = $this->confessions->findPublishedFeed($categoryId, $limit, max(1, $page), $tagIds, $sortEnum);
        $formatted = $this->formatCollection($paginated['items'] ?? null, $activeLocale);
        $ids = array_column($formatted, 'id');
        if ($ids !== []) {
            $this->hooks?->dispatch('confession.feed_loaded', ['confession_ids' => $ids, 'locale' => $activeLocale->value]);
        }

        return [
            'items' => $formatted,
            'total' => is_int($paginated['total'] ?? null) ? $paginated['total'] : count($formatted),
            'current_page' => is_int($paginated['current_page'] ?? null) ? $paginated['current_page'] : 1,
            'last_page' => is_int($paginated['last_page'] ?? null) ? $paginated['last_page'] : 1,
            'active_category' => $cleanCat, 'active_tag' => $cleanTag, 'active_sort' => $sortEnum->value,
        ];
    }

    public function getFeedByIds(array $ids, ?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $paginated = $this->confessions->findPublishedFeed(null, max(1, count($ids)), 1, $ids);

        return ['items' => $this->formatCollection($paginated['items'] ?? null, $activeLocale)];
    }

    public function generateOpToken(int $confessionId): string
    {
        return hash_hmac('sha256', 'cf_op:' . $confessionId, 'itirof-op-token-v1');
    }

    public function findDetailBySlug(string $slug, ?Locale $locale = null, bool $incrementView = false): ?array
    {
        $confession = $this->confessions->findBySlug($slug);
        if ($confession === null || !in_array($confession->status(), [ConfessionStatus::PUBLISHED, ConfessionStatus::FEATURED], true)) {
            return null;
        }
        if ($incrementView) {
            $confession = $this->confessions->incrementViewCount($confession);
        }

        return $this->formatConfession($confession, $locale ?? $this->translator->locale());
    }

    public function getPopularByAllPeriods(int $limit = 4, ?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $result = [];
        foreach (PopularPeriod::cases() as $period) {
            $result[$period->value] = $this->formatCollection($this->confessions->findPopularByPeriod($period, $limit), $activeLocale);
        }

        return $result;
    }

    public function getRelated(int $excludeId, int $categoryId, int $limit = 3, ?Locale $locale = null): array
    {
        return $this->formatCollection($this->confessions->findRelated($excludeId, $categoryId, $limit), $locale ?? $this->translator->locale());
    }

    public function getCategoriesWithCounts(?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $counts = $this->confessions->countByCategory();
        $items = [];
        foreach ($this->categories->findActiveOrderedWithTranslations() as $category) {
            if ($category instanceof Category) {
                $cid = $category->id() ?? 0;
                $items[] = [
                    'id' => $cid, 'slug' => $category->slug(),
                    'name' => $this->categories->resolveName($category, $activeLocale),
                    'description' => $this->categories->resolveDescription($category, $activeLocale),
                    'icon_class' => $category->iconClass(), 'accent_variant' => $category->accentVariant(),
                    'count' => $counts[$cid] ?? 0,
                ];
            }
        }

        return $items;
    }

    public function getAuthorRoles(?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $items = [];
        foreach ($this->roles->findAllOrderedWithTranslations() as $role) {
            if ($role instanceof AuthorRole) {
                $items[] = ['id' => $role->id() ?? 0, 'slug' => $role->slug(), 'name' => $this->roles->resolveName($role, $activeLocale), 'icon_class' => $role->iconClass()];
            }
        }

        return $items;
    }

    public function getTrendingTags(int $limit = 10): array
    {
        $items = [];
        foreach ($this->tags->findTrending($limit) as $tag) {
            if ($tag instanceof Tag) {
                $items[] = ['id' => $tag->id() ?? 0, 'slug' => $tag->slug(), 'name' => $tag->name(), 'usage_count' => $tag->usageCount()];
            }
        }

        return $items;
    }

    public function create(CreateConfessionRequest $dto, ?int $userId = null, ?string $ip = null): Confession
    {
        $category = $this->categories->findById($dto->category_id);
        if ($category === null || !$category->isActive()) {
            throw new ValidationException(['category_id' => [ConfessionLang::ERROR_INVALID_CATEGORY->value]]);
        }
        $role = $this->roles->findById($dto->author_role_id)
            ?? throw new ValidationException(['author_role_id' => [ConfessionLang::ERROR_INVALID_ROLE->value]]);

        $cleanTitle = $this->sanitizer->cleanText($dto->title);
        $cleanBody = $this->sanitizer->cleanText($dto->body);
        $cleanAlias = $this->sanitizer->cleanText($dto->author_alias);
        $screening = $this->screener?->screen(new ContentScreeningSubject(
            'confession.create',
            [
                'title' => $cleanTitle, 'body' => $cleanBody, 'author_alias' => $cleanAlias, 'tags' => $dto->tags,
                'poll_question' => $dto->poll_question,
                'poll_options' => implode(' ', [$dto->poll_option_1, $dto->poll_option_2, $dto->poll_option_3, $dto->poll_option_4]),
            ],
            $this->translator->locale(),
            $userId,
        ));
        if ($screening !== null) {
            $cleanTitle = $screening->maskedField('title', $cleanTitle);
            $cleanBody = $screening->maskedField('body', $cleanBody);
            $cleanAlias = $screening->maskedField('author_alias', $cleanAlias);
        }
        $nextNumber = $this->confessions->nextSerialNumber();
        $requiresApproval = ($this->settings?->isModerationRequired() ?? false) || ($screening?->isFlagged() ?? false);
        $initialStatus = $requiresApproval ? ConfessionStatus::PENDING : ConfessionStatus::PUBLISHED;
        $mood = StoryMood::tryFrom(strtolower(trim($dto->story_mood))) ?? StoryMood::WARM;

        $confession = $this->confessions->save(new Confession([
            ConfessionColumn::SERIAL_CODE->value => '#' . $nextNumber,
            ConfessionColumn::SLUG->value => 'itiraf-' . $nextNumber . '-' . $this->slugger->slugify(mb_substr($cleanTitle, 0, 60)),
            ConfessionColumn::CATEGORY_ID->value => $category->id() ?? 1,
            ConfessionColumn::AUTHOR_ROLE_ID->value => $role->id() ?? 1,
            ConfessionColumn::AUTHOR_ALIAS->value => $cleanAlias,
            ConfessionColumn::TITLE->value => $cleanTitle,
            ConfessionColumn::EXCERPT->value => mb_substr($cleanBody, 0, 220),
            ConfessionColumn::BODY->value => $cleanBody,
            ConfessionColumn::IS_STORY->value => 0,
            ConfessionColumn::STORY_MOOD->value => $mood->value,
            ConfessionColumn::STORY_AVATAR_ICON->value => $role->iconClass(),
            ConfessionColumn::IS_FEATURED->value => 0, ConfessionColumn::IS_EDITOR_PICK->value => 0,
            ConfessionColumn::POPULAR_PERIOD->value => PopularPeriod::TODAY->value,
            ConfessionColumn::VIEW_COUNT->value => 1, ConfessionColumn::UPVOTE_COUNT->value => 1,
            ConfessionColumn::COMMENT_COUNT->value => 0, ConfessionColumn::SHARE_COUNT->value => 0,
            ConfessionColumn::STATUS->value => $initialStatus->value,
            ConfessionColumn::PUBLISHED_AT->value => $requiresApproval ? null : gmdate('c'),
            ConfessionColumn::VERSION->value => 1,
        ]));

        $confessionId = $confession->id() ?? 0;
        $this->attachParsedTags($confessionId, $dto->tags);
        $this->hooks?->filter(self::HOOK_CONFESSION_CREATED, $confessionId, [
            'confession_id' => $confessionId, 'serial_code' => $confession->serialCode(), 'status' => $initialStatus->value,
            'poll_question' => $dto->poll_question,
            'poll_options' => [$dto->poll_option_1, $dto->poll_option_2, $dto->poll_option_3, $dto->poll_option_4],
            'locale' => $this->translator->locale()->value,
        ]);
        $this->settings?->flushViewCache();
        $this->audit->record(SecurityEvent::EXTENSION_ACTION, $userId, ['extension' => ConfessionProvider::VENDOR_NAMESPACE, 'action' => 'confession.create', 'id' => $confessionId], $ip);

        return $confession;
    }

    public function formatConfession(Confession $confession, Locale $locale): array
    {
        $category = $confession->relation(ConfessionRelation::CATEGORY);
        $role = $confession->relation(ConfessionRelation::AUTHOR_ROLE);
        $tagsRel = $confession->relation(ConfessionRelation::TAGS);
        $tagList = [];
        if ($tagsRel instanceof EntityCollection) {
            foreach ($tagsRel as $tag) {
                if ($tag instanceof Tag) {
                    $tagList[] = ['slug' => $tag->slug(), 'name' => $tag->name()];
                }
            }
        }

        $detailUrl = '#';
        try {
            $detailUrl = $this->router->url(ConfessionRoute::DETAIL->value, ['slug' => $confession->slug()], $locale);
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);
        }

        return [
            'id' => $confession->id() ?? 0, 'serial_code' => $confession->serialCode(), 'slug' => $confession->slug(),
            'detail_url' => $detailUrl, 'category_id' => $confession->categoryId(),
            'category_slug' => $category instanceof Category ? $category->slug() : '',
            'category_name' => $category instanceof Category ? $this->categories->resolveName($category, $locale) : '',
            'category_icon' => $category instanceof Category ? $category->iconClass() : ConfessionIcon::DEFAULT_CATEGORY->value,
            'category_accent' => $category instanceof Category ? $category->accentVariant() : 'coral',
            'author_alias' => $confession->authorAlias(),
            'author_role_name' => $role instanceof AuthorRole ? $this->roles->resolveName($role, $locale) : '',
            'author_role_icon' => $role instanceof AuthorRole ? $role->iconClass() : ConfessionIcon::DEFAULT_ROLE->value,
            'title' => $confession->title(), 'excerpt' => $confession->excerpt(), 'body' => $confession->body(),
            'is_story' => $confession->isStory(), 'story_mood' => $confession->storyMood(),
            'story_avatar_icon' => $confession->storyAvatarIcon(), 'is_featured' => $confession->isFeatured(),
            'is_editor_pick' => $confession->isEditorPick(), 'view_count' => $confession->viewCount(),
            'upvote_count' => $confession->upvoteCount(), 'comment_count' => $confession->commentCount(),
            'share_count' => $confession->shareCount(), 'status' => $confession->status()->value,
            'published_at' => $confession->publishedAt() ?? '', 'tags' => $tagList,
        ];
    }

    private function formatCollection(mixed $collection, Locale $locale): array
    {
        if (!$collection instanceof EntityCollection) {
            return [];
        }
        $list = [];
        foreach ($collection as $confession) {
            if ($confession instanceof Confession) {
                $list[] = $this->formatConfession($confession, $locale);
            }
        }

        return $list;
    }

    private function attachParsedTags(int $confessionId, string $rawTags): void
    {
        if ($confessionId <= 0 || trim($rawTags) === '') {
            return;
        }
        $parts = preg_split('/[,;\s]+/', trim($rawTags)) ?: [];
        foreach (array_slice($parts, 0, 5) as $part) {
            $clean = ltrim($this->sanitizer->cleanText($part), '#');
            $slug = $clean !== '' ? $this->slugger->slugify($clean) : '';
            if ($slug !== '') {
                $tag = $this->tags->findOrCreateBySlugAndName($slug, '#' . $clean);
                if ($tag->id() !== null) {
                    $this->tags->attachToConfession($confessionId, $tag->id());
                }
            }
        }
    }
}
