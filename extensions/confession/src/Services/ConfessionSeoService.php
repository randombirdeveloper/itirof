<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Config\FileConfig;
use App\Contracts\ConfigInterface;
use App\Enums\ConfigKey;
use App\Enums\Locale;
use Extensions\Confession\Entities\Category;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Entities\Faq;
use Extensions\Confession\Enums\FaqGroup;
use Extensions\Confession\Repositories\CategoryRepository;
use Extensions\Confession\Repositories\ConfessionRepository;
use Extensions\Confession\Repositories\FaqRepository;
use Extensions\Feed\DTO\FeedItem;
use Extensions\Seo\DTO\SitemapEntry;
use Extensions\Seo\Enums\SeoChangeFreq;

final readonly class ConfessionSeoService
{
    public function __construct(
        private ConfessionRepository $confessions,
        private CategoryRepository $categories,
        private FaqRepository $faqs,
        private ConfigInterface $config,
    ) {}

    public function buildDiscussionForumPosting(array $confession, string $siteUrl): array
    {
        $slug = is_string($confession['slug'] ?? null) ? $confession['slug'] : '';
        $detailUrl = $siteUrl . '/en/confessions/' . $slug;
        $title = is_string($confession['title'] ?? null) ? $confession['title'] : '';
        $body = is_string($confession['content'] ?? null) ? $confession['content'] : '';
        $publishedAt = is_string($confession['published_at'] ?? null) ? $confession['published_at'] : gmdate('c');
        $roleName = is_string($confession['author_role'] ?? null) ? $confession['author_role'] : 'Anonymous';
        $views = is_numeric($confession['views'] ?? null) ? (int) $confession['views'] : 0;
        $upvotes = is_numeric($confession['upvotes'] ?? null) ? (int) $confession['upvotes'] : 0;
        $comments = is_numeric($confession['comments'] ?? null) ? (int) $confession['comments'] : 0;

        return [
            '@context' => 'https://schema.org',
            '@type' => 'DiscussionForumPosting',
            '@id' => $detailUrl . '#posting',
            'headline' => $title,
            'articleBody' => $body,
            'datePublished' => $publishedAt,
            'dateModified' => $publishedAt,
            'mainEntityOfPage' => $detailUrl,
            'author' => [
                '@type' => 'Person',
                'name' => $roleName,
            ],
            'interactionStatistic' => [
                [
                    '@type' => 'InteractionCounter',
                    'interactionType' => 'https://schema.org/LikeAction',
                    'userInteractionCount' => $upvotes,
                ],
                [
                    '@type' => 'InteractionCounter',
                    'interactionType' => 'https://schema.org/CommentAction',
                    'userInteractionCount' => $comments,
                ],
                [
                    '@type' => 'InteractionCounter',
                    'interactionType' => 'https://schema.org/WatchAction',
                    'userInteractionCount' => $views,
                ],
            ],
        ];
    }

    public function buildBreadcrumbList(array $crumbs): array
    {
        $elements = [];
        $position = 1;
        foreach ($crumbs as $name => $item) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => (string) $name,
                'item' => is_scalar($item) ? (string) $item : '',
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }

    public function buildFaqSchema(FaqGroup $group, Locale $locale): array
    {
        $faqs = $this->faqs->findByGroupWithTranslations($group, 20);
        $entities = [];

        foreach ($faqs as $faq) {
            if (!$faq instanceof Faq) {
                continue;
            }
            $qa = $this->faqs->resolveQuestionAndAnswer($faq, $locale);
            $question = is_string($qa['question'] ?? null) ? $qa['question'] : '';
            $answer = is_string($qa['answer'] ?? null) ? $qa['answer'] : '';
            if ($question !== '' && $answer !== '') {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => $question,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => strip_tags($answer),
                    ],
                ];
            }
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    public function provideSitemapEntries(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $entries = isset($value['entries']) && is_array($value['entries']) ? $value['entries'] : [];

        $hasSitemapEntry = class_exists(SitemapEntry::class);
        $confessions = $this->confessions->findPublishedForSitemap(500);

        foreach ($confessions as $confession) {
            if (!$confession instanceof Confession || $confession->slug() === '') {
                continue;
            }

            $slug = $confession->slug();
            $lastmod = $confession->publishedAt() !== null ? substr($confession->publishedAt(), 0, 10) : date('Y-m-d');

            foreach (Locale::cases() as $loc) {
                $url = $siteUrl . '/' . $loc->value . '/confessions/' . $slug;
                if ($hasSitemapEntry) {
                    $entries[] = new SitemapEntry(
                        loc: $url,
                        lastmod: $lastmod,
                        changefreq: SeoChangeFreq::WEEKLY,
                        priority: 0.8,
                    );
                }
            }
        }

        $categories = $this->categories->findActiveOrderedWithTranslations();
        foreach ($categories as $category) {
            if (!$category instanceof Category || $category->slug() === '') {
                continue;
            }
            foreach (Locale::cases() as $loc) {
                $url = $siteUrl . '/' . $loc->value . '/confessions?category=' . $category->slug();
                if ($hasSitemapEntry) {
                    $entries[] = new SitemapEntry(
                        loc: $url,
                        lastmod: date('Y-m-d'),
                        changefreq: SeoChangeFreq::DAILY,
                        priority: 0.7,
                    );
                }
            }
        }

        $value['entries'] = $entries;

        return $value;
    }

    public function provideFeedItems(mixed $value): mixed
    {
        if (!is_array($value) || !class_exists(FeedItem::class)) {
            return $value;
        }

        $limit = isset($value['limit']) && is_numeric($value['limit']) ? (int) $value['limit'] : 50;
        $localeStr = isset($value['locale']) && is_string($value['locale']) ? $value['locale'] : 'en';
        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');

        $confessions = $this->confessions->findPublishedForFeed($limit);
        $items = isset($value['items']) && is_array($value['items']) ? $value['items'] : [];

        foreach ($confessions as $confession) {
            if (!$confession instanceof Confession) {
                continue;
            }

            $slug = $confession->slug();
            $url = $siteUrl . '/' . $localeStr . '/confessions/' . $slug;
            $items[] = new FeedItem(
                id: (string) $confession->id(),
                title: $confession->title() !== '' ? $confession->title() : '#' . $confession->serialCode(),
                url: $url,
                content: $confession->body(),
                publishedAt: $confession->publishedAt() ?? gmdate('c'),
                author: 'Anonymous',
                language: $localeStr,
            );
        }

        $value['items'] = $items;

        return $value;
    }
}
