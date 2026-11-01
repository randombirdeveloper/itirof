<?php

declare(strict_types=1);

namespace Extensions\Announcement\Services;

use App\Entities\EntityCollection;
use App\Enums\Locale;
use Extensions\Announcement\Entities\Announcement;
use Extensions\Announcement\Entities\AnnouncementTranslation;
use Extensions\Announcement\Enums\AnnouncementColumn;
use Extensions\Announcement\Enums\AnnouncementPageScope;
use Extensions\Announcement\Enums\AnnouncementPlacement;
use Extensions\Announcement\Enums\AnnouncementRelation;
use Extensions\Announcement\Enums\AnnouncementStatus;
use Extensions\Announcement\Enums\AnnouncementVariant;
use Extensions\Announcement\Repositories\AnnouncementRepository;

final readonly class AnnouncementService
{
    public function __construct(
        private AnnouncementRepository $announcements = new AnnouncementRepository(),
    ) {}

    public function listBannerAnnouncements(
        Locale $locale,
        string $requestedSlug = 'latest',
        string $slot = '',
        string $componentPageScope = 'all',
        int $limit = 2,
    ): array {
        $compScope = AnnouncementPageScope::tryFrom($componentPageScope) ?? AnnouncementPageScope::ALL;
        if (!$compScope->matchesPage($slot)) {
            return [];
        }

        if ($requestedSlug !== '' && $requestedSlug !== 'latest') {
            $single = $this->announcements->findBySlugWithTranslations($requestedSlug);
            if (!$single instanceof Announcement) {
                return [];
            }
            $status = $this->stringAttr($single, AnnouncementColumn::STATUS);
            $recordScope = AnnouncementPageScope::tryFrom($this->stringAttr($single, AnnouncementColumn::PAGE_SCOPE, 'all')) ?? AnnouncementPageScope::ALL;
            if ($status !== AnnouncementStatus::ACTIVE->value || !$recordScope->matchesPage($slot)) {
                return [];
            }

            return [$this->presentAnnouncement($single, $locale)];
        }

        $items = $this->announcements->findActiveByPlacement(AnnouncementPlacement::BANNER, max(1, $limit * 2));

        return $this->filterAndPresent($items, $locale, $slot, $limit);
    }

    public function listSidebarAnnouncements(
        Locale $locale,
        string $slot = '',
        string $componentPageScope = 'all',
        int $limit = 3,
    ): array {
        $compScope = AnnouncementPageScope::tryFrom($componentPageScope) ?? AnnouncementPageScope::ALL;
        if (!$compScope->matchesPage($slot)) {
            return [];
        }

        $items = $this->announcements->findActiveByPlacement(AnnouncementPlacement::SIDEBAR, max(1, $limit * 2));

        return $this->filterAndPresent($items, $locale, $slot, $limit);
    }

    public function presentAnnouncement(Announcement $announcement, Locale $locale): array
    {
        $id = $announcement->id() ?? 0;
        $translations = $announcement->relation(AnnouncementRelation::TRANSLATIONS);
        $translation = $this->resolveTranslation($translations, $locale);
        $trFields = $this->resolveTranslation($translations, Locale::TR);
        $enFields = $this->resolveTranslation($translations, Locale::EN);
        $variantValue = $this->stringAttr($announcement, AnnouncementColumn::VARIANT, AnnouncementVariant::PRIMARY->value);
        $variant = AnnouncementVariant::tryFrom($variantValue) ?? AnnouncementVariant::PRIMARY;
        $iconClass = $this->stringAttr($announcement, AnnouncementColumn::ICON_CLASS);

        $placement = $this->stringAttr($announcement, AnnouncementColumn::PLACEMENT, AnnouncementPlacement::BOTH->value);
        $pageScope = $this->stringAttr($announcement, AnnouncementColumn::PAGE_SCOPE, AnnouncementPageScope::ALL->value);
        $status = $this->stringAttr($announcement, AnnouncementColumn::STATUS, AnnouncementStatus::ACTIVE->value);

        return [
            'id' => $id,
            'slug' => $this->stringAttr($announcement, AnnouncementColumn::SLUG),
            'variant' => $variant->value,
            'variant_label' => 'ext.announcement.variant.' . $variant->value,
            'placement' => $placement,
            'placement_label' => 'ext.announcement.placement.' . $placement,
            'page_scope' => $pageScope,
            'page_scope_label' => 'ext.announcement.scope.' . $pageScope,
            'status' => $status,
            'status_label' => 'ext.announcement.status.' . $status,
            'icon_class' => $iconClass !== '' ? $iconClass : $variant->defaultIcon(),
            'is_pinned' => (bool) $announcement->get(AnnouncementColumn::IS_PINNED),
            'is_dismissible' => (bool) $announcement->get(AnnouncementColumn::IS_DISMISSIBLE),
            'badge_label' => $translation['badge_label'],
            'title' => $translation['title'],
            'body' => $translation['body'],
            'cta_label' => $translation['cta_label'],
            'cta_url' => $translation['cta_url'],
            'title_tr' => $trFields['title'],
            'title_en' => $enFields['title'],
            'body_tr' => $trFields['body'],
            'body_en' => $enFields['body'],
            'badge_tr' => $trFields['badge_label'],
            'badge_en' => $enFields['badge_label'],
            'cta_label_tr' => $trFields['cta_label'],
            'cta_label_en' => $enFields['cta_label'],
            'cta_url_tr' => $trFields['cta_url'],
            'cta_url_en' => $enFields['cta_url'],
        ];
    }

    private function filterAndPresent(EntityCollection $items, Locale $locale, string $slot, int $limit): array
    {
        $result = [];
        foreach ($items as $item) {
            if (!$item instanceof Announcement) {
                continue;
            }
            $scopeRaw = $this->stringAttr($item, AnnouncementColumn::PAGE_SCOPE, 'all');
            $scope = AnnouncementPageScope::tryFrom($scopeRaw) ?? AnnouncementPageScope::ALL;
            if (!$scope->matchesPage($slot)) {
                continue;
            }
            $result[] = $this->presentAnnouncement($item, $locale);
            if (count($result) >= $limit) {
                break;
            }
        }

        return $result;
    }

    private function resolveTranslation(mixed $translations, Locale $locale): array
    {
        $fallback = null;
        if ($translations instanceof EntityCollection) {
            foreach ($translations as $tr) {
                if (!$tr instanceof AnnouncementTranslation) {
                    continue;
                }
                $locRaw = $tr->get(AnnouncementColumn::LOCALE);
                $loc = is_string($locRaw) ? $locRaw : '';
                if ($loc === $locale->value) {
                    return $this->extractTranslationFields($tr);
                }
                if ($fallback === null) {
                    $fallback = $tr;
                }
            }
        }

        return $fallback instanceof AnnouncementTranslation
            ? $this->extractTranslationFields($fallback)
            : ['badge_label' => '', 'title' => '', 'body' => '', 'cta_label' => '', 'cta_url' => ''];
    }

    private function extractTranslationFields(AnnouncementTranslation $tr): array
    {
        return [
            'badge_label' => $this->trString($tr, AnnouncementColumn::BADGE_LABEL),
            'title' => $this->trString($tr, AnnouncementColumn::TITLE),
            'body' => $this->trString($tr, AnnouncementColumn::BODY),
            'cta_label' => $this->trString($tr, AnnouncementColumn::CTA_LABEL),
            'cta_url' => $this->trString($tr, AnnouncementColumn::CTA_URL),
        ];
    }

    private function stringAttr(Announcement $entity, AnnouncementColumn $column, string $default = ''): string
    {
        $raw = $entity->get($column);

        return is_string($raw) && $raw !== '' ? $raw : $default;
    }

    private function trString(AnnouncementTranslation $entity, AnnouncementColumn $column): string
    {
        $raw = $entity->get($column);

        return is_string($raw) ? $raw : '';
    }
}
