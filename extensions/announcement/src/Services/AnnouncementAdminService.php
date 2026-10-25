<?php

declare(strict_types=1);

namespace Extensions\Announcement\Services;

use App\Contracts\CacheStoreInterface;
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
        private ?CacheStoreInterface $cache = null,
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
        $titleTr = trim($this->sanitizer->cleanText($request->title_tr));
        $titleEn = trim($this->sanitizer->cleanText($request->title_en));
        $bodyTr = trim($this->sanitizer->cleanText($request->body_tr));
        $bodyEn = trim($this->sanitizer->cleanText($request->body_en));
        $badgeTr = trim($this->sanitizer->cleanText($request->badge_tr)) ?: 'DUYURU';
        $badgeEn = trim($this->sanitizer->cleanText($request->badge_en)) ?: 'NOTICE';
        $ctaLabelTr = trim($this->sanitizer->cleanText($request->cta_label_tr));
        $ctaLabelEn = trim($this->sanitizer->cleanText($request->cta_label_en));
        $ctaUrlTr = trim($this->sanitizer->cleanText($request->cta_url_tr));
        $ctaUrlEn = trim($this->sanitizer->cleanText($request->cta_url_en));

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

        $this->cache?->clear();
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

        $announcement->fill([
            AnnouncementColumn::STATUS->value => $status->value,
            AnnouncementColumn::PLACEMENT->value => $placement->value,
            AnnouncementColumn::PAGE_SCOPE->value => $scope->value,
            AnnouncementColumn::VARIANT->value => $variant->value,
            AnnouncementColumn::ICON_CLASS->value => $variant->defaultIcon(),
        ]);
        $this->announcements->save($announcement);
        $this->cache?->clear();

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
        $this->cache?->clear();
    }
}
