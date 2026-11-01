<?php

declare(strict_types=1);

namespace Extensions\Announcement\Services;

use App\Enums\Locale;
use App\Exceptions\NotFoundException;
use App\Support\Sanitizer;
use App\Support\Slugger;
use Extensions\Announcement\DTO\Request\CreateAnnouncementRequest;
use Extensions\Announcement\DTO\Request\DeleteAnnouncementRequest;
use Extensions\Announcement\DTO\Request\UpdateAnnouncementStatusRequest;
use Extensions\Announcement\Entities\Announcement;
use Extensions\Announcement\Enums\AnnouncementColumn;
use Extensions\Announcement\Enums\AnnouncementPageScope;
use Extensions\Announcement\Enums\AnnouncementPlacement;
use Extensions\Announcement\Enums\AnnouncementStatus;
use Extensions\Announcement\Enums\AnnouncementVariant;
use Extensions\Announcement\Repositories\AnnouncementRepository;
use Extensions\Announcement\Repositories\AnnouncementTranslationRepository;

final readonly class AnnouncementAdminService
{
    public function __construct(
        private AnnouncementRepository $announcements = new AnnouncementRepository(),
        private AnnouncementTranslationRepository $translations = new AnnouncementTranslationRepository(),
        private AnnouncementService $announcementService = new AnnouncementService(),
        private Sanitizer $sanitizer = new Sanitizer(),
        private Slugger $slugger = new Slugger(),
    ) {}

    public function listAllForAdmin(Locale $locale): array
    {
        $items = $this->announcements->findAllWithTranslations(50);
        $rows = [];
        foreach ($items as $item) {
            if ($item instanceof Announcement) {
                $rows[] = $this->announcementService->presentAnnouncement($item, $locale);
            }
        }

        return $rows;
    }

    public function createAnnouncement(CreateAnnouncementRequest $request, Locale $locale): array
    {
        $rawTitleTr = trim($this->sanitizer->cleanText($request->title_tr));
        $rawTitleEn = trim($this->sanitizer->cleanText($request->title_en));
        $titleTr = $rawTitleTr !== '' ? $rawTitleTr : $rawTitleEn;
        $titleEn = $rawTitleEn !== '' ? $rawTitleEn : $rawTitleTr;
        $rawBodyTr = trim($this->sanitizer->cleanText($request->body_tr));
        $rawBodyEn = trim($this->sanitizer->cleanText($request->body_en));
        $bodyTr = $rawBodyTr !== '' ? $rawBodyTr : $rawBodyEn;
        $bodyEn = $rawBodyEn !== '' ? $rawBodyEn : $rawBodyTr;
        if (mb_strlen($titleTr) < 3 || mb_strlen($bodyTr) < 5) {
            throw new \App\Exceptions\ValidationException(['title_tr' => [\App\Enums\LangKey::VALIDATION_REQUIRED->value]]);
        }
        $rawBadgeTr = trim($this->sanitizer->cleanText($request->badge_tr));
        $rawBadgeEn = trim($this->sanitizer->cleanText($request->badge_en));
        $badgeTr = $rawBadgeTr !== '' ? $rawBadgeTr : ($rawBadgeEn !== '' ? $rawBadgeEn : 'DUYURU');
        $badgeEn = $rawBadgeEn !== '' ? $rawBadgeEn : ($rawBadgeTr !== '' ? $rawBadgeTr : 'NOTICE');
        $rawCtaLabelTr = trim($this->sanitizer->cleanText($request->cta_label_tr));
        $rawCtaLabelEn = trim($this->sanitizer->cleanText($request->cta_label_en));
        $ctaLabelTr = $rawCtaLabelTr !== '' ? $rawCtaLabelTr : $rawCtaLabelEn;
        $ctaLabelEn = $rawCtaLabelEn !== '' ? $rawCtaLabelEn : $rawCtaLabelTr;
        $rawCtaUrlTr = $this->sanitizer->sanitizeUrl($request->cta_url_tr);
        $rawCtaUrlEn = $this->sanitizer->sanitizeUrl($request->cta_url_en);
        $ctaUrlTr = $rawCtaUrlTr !== '' ? $rawCtaUrlTr : $rawCtaUrlEn;
        $ctaUrlEn = $rawCtaUrlEn !== '' ? $rawCtaUrlEn : $rawCtaUrlTr;

        $variant = AnnouncementVariant::tryFrom($request->variant) ?? AnnouncementVariant::PRIMARY;
        $placement = AnnouncementPlacement::tryFrom($request->placement) ?? AnnouncementPlacement::BOTH;
        $scope = AnnouncementPageScope::tryFrom($request->page_scope) ?? AnnouncementPageScope::ALL;
        $status = AnnouncementStatus::tryFrom($request->status) ?? AnnouncementStatus::ACTIVE;

        $slugBase = $this->slugger->slugify($titleEn !== '' ? $titleEn : $titleTr);
        $slug = ($slugBase !== '' ? substr($slugBase, 0, 80) : 'announcement') . '-' . substr(bin2hex(random_bytes(3)), 0, 5);

        $announcement = $this->announcements->save(new Announcement([
            AnnouncementColumn::SLUG->value => $slug,
            AnnouncementColumn::VARIANT->value => $variant->value,
            AnnouncementColumn::PLACEMENT->value => $placement->value,
            AnnouncementColumn::PAGE_SCOPE->value => $scope->value,
            AnnouncementColumn::ICON_CLASS->value => $variant->defaultIcon(),
            AnnouncementColumn::IS_PINNED->value => $request->is_pinned === 1 ? 1 : 0,
            AnnouncementColumn::IS_DISMISSIBLE->value => $request->is_dismissible === 1 ? 1 : 0,
            AnnouncementColumn::STATUS->value => $status->value,
            AnnouncementColumn::SORT_ORDER->value => $request->is_pinned === 1 ? 1 : 10,
            AnnouncementColumn::VERSION->value => 1,
        ]));

        $id = $announcement->id() ?? 0;
        $this->translations->saveTranslation(
            $id,
            Locale::TR,
            $badgeTr,
            $titleTr,
            $bodyTr,
            $ctaLabelTr !== '' ? $ctaLabelTr : null,
            $ctaUrlTr !== '' ? $ctaUrlTr : null,
        );
        $this->translations->saveTranslation(
            $id,
            Locale::EN,
            $badgeEn,
            $titleEn,
            $bodyEn,
            $ctaLabelEn !== '' ? $ctaLabelEn : null,
            $ctaUrlEn !== '' ? $ctaUrlEn : null,
        );

        $reloaded = $this->announcements->findBySlugWithTranslations($slug);

        return $reloaded instanceof Announcement ? $this->announcementService->presentAnnouncement($reloaded, $locale) : ['id' => $id, 'slug' => $slug];
    }

    public function updateStatusAndScope(UpdateAnnouncementStatusRequest $request, Locale $locale): array
    {
        $announcement = $this->announcements->findById($request->announcement_id);
        if (!$announcement instanceof Announcement) {
            throw new NotFoundException();
        }

        $status = AnnouncementStatus::tryFrom($request->status) ?? AnnouncementStatus::ACTIVE;
        $placement = AnnouncementPlacement::tryFrom($request->placement) ?? AnnouncementPlacement::BOTH;
        $scope = AnnouncementPageScope::tryFrom($request->page_scope) ?? AnnouncementPageScope::ALL;
        $variant = AnnouncementVariant::tryFrom($request->variant) ?? AnnouncementVariant::PRIMARY;

        $hasContentFields = $request->title_tr !== null || $request->title_en !== null
            || $request->body_tr !== null || $request->body_en !== null
            || $request->badge_tr !== null || $request->badge_en !== null
            || $request->cta_label_tr !== null || $request->cta_label_en !== null
            || $request->cta_url_tr !== null || $request->cta_url_en !== null;

        $updates = [
            AnnouncementColumn::STATUS->value => $status->value,
            AnnouncementColumn::PLACEMENT->value => $placement->value,
            AnnouncementColumn::PAGE_SCOPE->value => $scope->value,
            AnnouncementColumn::VARIANT->value => $variant->value,
            AnnouncementColumn::ICON_CLASS->value => $variant->defaultIcon(),
        ];

        if ($request->is_pinned !== null || $hasContentFields) {
            $pinned = ($request->is_pinned ?? 0) === 1 ? 1 : 0;
            $updates[AnnouncementColumn::IS_PINNED->value] = $pinned;
            $updates[AnnouncementColumn::SORT_ORDER->value] = $pinned === 1 ? 1 : 10;
        }
        if ($request->is_dismissible !== null || $hasContentFields) {
            $updates[AnnouncementColumn::IS_DISMISSIBLE->value] = ($request->is_dismissible ?? 0) === 1 ? 1 : 0;
        }

        $announcement->fill($updates);
        $this->announcements->save($announcement);

        $id = $announcement->id() ?? $request->announcement_id;
        if ($hasContentFields && $id > 0) {
            $cp = $this->announcementService->presentAnnouncement($announcement, $locale);
            $strVal = static fn(string $k): string => is_string($cp[$k] ?? null) ? $cp[$k] : '';
            $hasTitle = $request->title_tr !== null || $request->title_en !== null;
            $rawTitleTr = $hasTitle ? trim($this->sanitizer->cleanText($request->title_tr ?? '')) : $strVal('title_tr');
            $rawTitleEn = $hasTitle ? trim($this->sanitizer->cleanText($request->title_en ?? '')) : $strVal('title_en');
            $titleTr = $rawTitleTr !== '' ? $rawTitleTr : ($rawTitleEn !== '' ? $rawTitleEn : $strVal('title'));
            $titleEn = $rawTitleEn !== '' ? $rawTitleEn : $titleTr;

            $hasBody = $request->body_tr !== null || $request->body_en !== null;
            $rawBodyTr = $hasBody ? trim($this->sanitizer->cleanText($request->body_tr ?? '')) : $strVal('body_tr');
            $rawBodyEn = $hasBody ? trim($this->sanitizer->cleanText($request->body_en ?? '')) : $strVal('body_en');
            $bodyTr = $rawBodyTr !== '' ? $rawBodyTr : ($rawBodyEn !== '' ? $rawBodyEn : $strVal('body'));
            $bodyEn = $rawBodyEn !== '' ? $rawBodyEn : $bodyTr;

            $hasBadge = $request->badge_tr !== null || $request->badge_en !== null;
            $rawBadgeTr = $hasBadge ? trim($this->sanitizer->cleanText($request->badge_tr ?? '')) : $strVal('badge_tr');
            $rawBadgeEn = $hasBadge ? trim($this->sanitizer->cleanText($request->badge_en ?? '')) : $strVal('badge_en');
            $badgeTr = $rawBadgeTr !== '' ? $rawBadgeTr : ($rawBadgeEn !== '' ? $rawBadgeEn : 'DUYURU');
            $badgeEn = $rawBadgeEn !== '' ? $rawBadgeEn : ($rawBadgeTr !== '' ? $rawBadgeTr : 'NOTICE');

            $hasCtaLabel = $request->cta_label_tr !== null || $request->cta_label_en !== null;
            $rawCtaLabelTr = $hasCtaLabel ? trim($this->sanitizer->cleanText($request->cta_label_tr ?? '')) : $strVal('cta_label_tr');
            $rawCtaLabelEn = $hasCtaLabel ? trim($this->sanitizer->cleanText($request->cta_label_en ?? '')) : $strVal('cta_label_en');
            $ctaLabelTr = $rawCtaLabelTr !== '' ? $rawCtaLabelTr : $rawCtaLabelEn;
            $ctaLabelEn = $rawCtaLabelEn !== '' ? $rawCtaLabelEn : $rawCtaLabelTr;

            $hasCtaUrl = $request->cta_url_tr !== null || $request->cta_url_en !== null;
            $rawCtaUrlTr = $hasCtaUrl ? $this->sanitizer->sanitizeUrl($request->cta_url_tr ?? '') : $strVal('cta_url_tr');
            $rawCtaUrlEn = $hasCtaUrl ? $this->sanitizer->sanitizeUrl($request->cta_url_en ?? '') : $strVal('cta_url_en');
            $ctaUrlTr = $rawCtaUrlTr !== '' ? $rawCtaUrlTr : $rawCtaUrlEn;
            $ctaUrlEn = $rawCtaUrlEn !== '' ? $rawCtaUrlEn : $rawCtaUrlTr;

            if ($titleTr !== '' && $bodyTr !== '') {
                $this->translations->saveTranslation(
                    $id,
                    Locale::TR,
                    $badgeTr,
                    $titleTr,
                    $bodyTr,
                    $ctaLabelTr !== '' ? $ctaLabelTr : null,
                    $ctaUrlTr !== '' ? $ctaUrlTr : null,
                );
                $this->translations->saveTranslation(
                    $id,
                    Locale::EN,
                    $badgeEn,
                    $titleEn,
                    $bodyEn,
                    $ctaLabelEn !== '' ? $ctaLabelEn : null,
                    $ctaUrlEn !== '' ? $ctaUrlEn : null,
                );
            }
        }

        $rawSlug = $announcement->get(AnnouncementColumn::SLUG);
        $slug = is_string($rawSlug) ? $rawSlug : '';
        $reloaded = $this->announcements->findBySlugWithTranslations($slug);

        return $reloaded instanceof Announcement
            ? $this->announcementService->presentAnnouncement($reloaded, $locale)
            : ['id' => $request->announcement_id];
    }

    public function deleteAnnouncement(DeleteAnnouncementRequest $request): void
    {
        $announcement = $this->announcements->findById($request->announcement_id);
        if (!$announcement instanceof Announcement) {
            throw new NotFoundException();
        }

        $id = $announcement->id() ?? 0;
        $this->translations->deleteByAnnouncementId($id);
        $this->announcements->deleteById($id);
    }
}
