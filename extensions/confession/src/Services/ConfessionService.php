<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\SluggerInterface;
use App\Contracts\TranslatorInterface;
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
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Confession\Enums\ConfessionStatus;
use Extensions\Confession\Enums\PopularPeriod;
use Extensions\Confession\Enums\StoryMood;
use Extensions\Confession\Repositories\AuthorRoleRepository;
use Extensions\Confession\Repositories\CategoryRepository;
use Extensions\Confession\Repositories\ConfessionRepository;
use Extensions\Confession\Repositories\TagRepository;

final readonly class ConfessionService
{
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
    ) {}

    public function getFeed(?string $categorySlug = null, int $limit = 10, int $page = 1, ?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $categoryId = (is_string($categorySlug) && $categorySlug !== '' && $categorySlug !== 'all')
            ? $this->categories->findBySlug($categorySlug)?->id()
            : null;

        $paginated = $this->confessions->findPublishedFeed($categoryId, $limit, $page);
        $formatted = $this->formatCollection($paginated['items'] ?? null, $activeLocale);

        return [
            'items' => $formatted,
            'total' => is_int($paginated['total'] ?? null) ? $paginated['total'] : count($formatted),
            'current_page' => is_int($paginated['current_page'] ?? null) ? $paginated['current_page'] : 1,
            'last_page' => is_int($paginated['last_page'] ?? null) ? $paginated['last_page'] : 1,
        ];
    }

    public function findDetailBySlug(string $slug, ?Locale $locale = null): ?array
    {
        $confession = $this->confessions->findBySlug($slug);
        if ($confession === null || $confession->status() !== ConfessionStatus::PUBLISHED) {
            return null;
        }

        return $this->formatConfession($confession, $locale ?? $this->translator->locale());
    }

    public function getPopularByAllPeriods(int $limit = 4, ?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $result = [];
        foreach (PopularPeriod::cases() as $period) {
            $result[$period->value] = $this->formatCollection(
                $this->confessions->findPopularByPeriod($period, $limit),
                $activeLocale,
            );
        }

        return $result;
    }

    public function getRelated(int $excludeId, int $categoryId, int $limit = 3, ?Locale $locale = null): array
    {
        return $this->formatCollection(
            $this->confessions->findRelated($excludeId, $categoryId, $limit),
            $locale ?? $this->translator->locale(),
        );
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
                    'id' => $cid,
                    'slug' => $category->slug(),
                    'name' => $this->categories->resolveName($category, $activeLocale),
                    'icon_class' => $category->iconClass(),
                    'accent_variant' => $category->accentVariant(),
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
                $items[] = [
                    'id' => $role->id() ?? 0,
                    'slug' => $role->slug(),
                    'name' => $this->roles->resolveName($role, $activeLocale),
                    'icon_class' => $role->iconClass(),
                ];
            }
        }

        return $items;
    }

    public function getTrendingTags(int $limit = 10): array
    {
        $items = [];
        foreach ($this->tags->findTrending($limit) as $tag) {
            if ($tag instanceof Tag) {
                $items[] = [
                    'id' => $tag->id() ?? 0,
                    'slug' => $tag->slug(),
                    'name' => $tag->name(),
                    'usage_count' => $tag->usageCount(),
                ];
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

        $role = $this->roles->findById($dto->author_role_id);
        if ($role === null) {
            throw new ValidationException(['author_role_id' => [ConfessionLang::ERROR_INVALID_ROLE->value]]);
        }

        $cleanTitle = $this->sanitizer->cleanText($dto->title);
        $cleanBody = $this->sanitizer->cleanText($dto->body);
        $nextNumber = 8500 + $this->confessions->count() + 1;

        $confession = $this->confessions->save(new Confession([
            ConfessionColumn::SERIAL_CODE->value => '#' . $nextNumber,
            ConfessionColumn::SLUG->value => 'itiraf-' . $nextNumber . '-' . $this->slugger->slugify(mb_substr($cleanTitle, 0, 60)),
            ConfessionColumn::CATEGORY_ID->value => $category->id() ?? 1,
            ConfessionColumn::AUTHOR_ROLE_ID->value => $role->id() ?? 1,
            ConfessionColumn::AUTHOR_ALIAS->value => $this->sanitizer->cleanText($dto->author_alias),
            ConfessionColumn::TITLE->value => $cleanTitle,
            ConfessionColumn::EXCERPT->value => mb_substr($cleanBody, 0, 220),
            ConfessionColumn::BODY->value => $cleanBody,
            ConfessionColumn::IS_STORY->value => 0,
            ConfessionColumn::STORY_MOOD->value => StoryMood::WARM->value,
            ConfessionColumn::STORY_AVATAR_ICON->value => $role->iconClass(),
            ConfessionColumn::IS_FEATURED->value => 0,
            ConfessionColumn::IS_EDITOR_PICK->value => 0,
            ConfessionColumn::POPULAR_PERIOD->value => PopularPeriod::TODAY->value,
            ConfessionColumn::VIEW_COUNT->value => 1,
            ConfessionColumn::UPVOTE_COUNT->value => 1,
            ConfessionColumn::COMMENT_COUNT->value => 0,
            ConfessionColumn::SHARE_COUNT->value => 0,
            ConfessionColumn::STATUS->value => ConfessionStatus::PUBLISHED->value,
            ConfessionColumn::PUBLISHED_AT->value => gmdate('c'),
            ConfessionColumn::VERSION->value => 1,
        ]));

        $this->attachParsedTags($confession->id() ?? 0, $dto->tags);

        $this->audit->record(
            SecurityEvent::EXTENSION_ACTION,
            $userId,
            ['extension' => ConfessionProvider::VENDOR_NAMESPACE, 'action' => 'confession.create', 'id' => $confession->id() ?? 0],
            $ip,
        );

        return $confession;
    }

    public function formatConfession(Confession $confession, Locale $locale): array
    {
        $category = $confession->relation(\Extensions\Confession\Enums\ConfessionRelation::CATEGORY);
        $role = $confession->relation(\Extensions\Confession\Enums\ConfessionRelation::AUTHOR_ROLE);
        $tagsRel = $confession->relation(\Extensions\Confession\Enums\ConfessionRelation::TAGS);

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
        } catch (\Throwable) {
        }

        return [
            'id' => $confession->id() ?? 0,
            'serial_code' => $confession->serialCode(),
            'slug' => $confession->slug(),
            'detail_url' => $detailUrl,
            'category_id' => $confession->categoryId(),
            'category_slug' => $category instanceof Category ? $category->slug() : '',
            'category_name' => $category instanceof Category ? $this->categories->resolveName($category, $locale) : '',
            'category_icon' => $category instanceof Category ? $category->iconClass() : 'icon-folder',
            'category_accent' => $category instanceof Category ? $category->accentVariant() : 'coral',
            'author_alias' => $confession->authorAlias(),
            'author_role_name' => $role instanceof AuthorRole ? $this->roles->resolveName($role, $locale) : '',
            'author_role_icon' => $role instanceof AuthorRole ? $role->iconClass() : 'icon-user-secret',
            'title' => $confession->title(),
            'excerpt' => $confession->excerpt(),
            'body' => $confession->body(),
            'is_story' => $confession->isStory(),
            'story_mood' => $confession->storyMood(),
            'story_avatar_icon' => $confession->storyAvatarIcon(),
            'is_featured' => $confession->isFeatured(),
            'is_editor_pick' => $confession->isEditorPick(),
            'view_count' => $confession->viewCount(),
            'upvote_count' => $confession->upvoteCount(),
            'comment_count' => $confession->commentCount(),
            'share_count' => $confession->shareCount(),
            'published_at' => $confession->publishedAt() ?? '',
            'tags' => $tagList,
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
            if ($slug === '') {
                continue;
            }
            $tag = $this->tags->findOrCreateBySlugAndName($slug, '#' . $clean);
            if ($tag->id() !== null) {
                $this->tags->attachToConfession($confessionId, $tag->id());
            }
        }
    }
}
