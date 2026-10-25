<?php

declare(strict_types=1);

namespace Extensions\Announcement\Seeders;

use App\Contracts\SeederInterface;
use App\Database\SchemaBuilder;
use App\Enums\Locale;
use Extensions\Announcement\Entities\Announcement;
use Extensions\Announcement\Enums\AnnouncementColumn;
use Extensions\Announcement\Enums\AnnouncementPageScope;
use Extensions\Announcement\Enums\AnnouncementPlacement;
use Extensions\Announcement\Enums\AnnouncementStatus;
use Extensions\Announcement\Enums\AnnouncementVariant;
use Extensions\Announcement\Repositories\AnnouncementRepository;
use Extensions\Announcement\Repositories\AnnouncementTranslationRepository;
use Extensions\Pagebuilder\Enums\PagebuilderTable;
use Extensions\Pagebuilder\Services\LayoutService;

final class AnnouncementDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private readonly AnnouncementRepository $announcements = new AnnouncementRepository(),
        private readonly AnnouncementTranslationRepository $translations = new AnnouncementTranslationRepository(),
        private readonly ?SchemaBuilder $schema = null,
        private readonly ?LayoutService $layoutService = null,
    ) {}

    public function run(): void
    {
        if ($this->announcements->count() === 0) {
            $this->seedDefaultAnnouncements();
        }

        if ($this->schema !== null && $this->layoutService !== null && $this->schema->hasTable(PagebuilderTable::LAYOUTS)) {
            $this->seedPagebuilderSlots($this->layoutService);
        }
    }

    private function seedDefaultAnnouncements(): void
    {
        $this->seedRecord(
            slug: 'campus-community-rules-2026',
            variant: AnnouncementVariant::PRIMARY,
            placement: AnnouncementPlacement::BOTH,
            scope: AnnouncementPageScope::ALL,
            isPinned: true,
            isDismissible: true,
            sortOrder: 1,
            trBadge: 'TOPLULUK DUYURUSU',
            enBadge: 'COMMUNITY NOTICE',
            trTitle: 'Anonimlik ve Kişisel Veri Güvenliği İlkeleri Güncellendi',
            enTitle: 'Anonymity and Personal Data Protection Guidelines Updated',
            trBody: 'Paylaşımlarınızda üçüncü kişilerin açık kimlik, telefon veya özel hayat verilerine yer vermeyiniz. KVKK ve topluluk kurallarına uygun içerikler anında yayına alınır.',
            enBody: 'Please do not include third-party full names, phone numbers, or private data in your confessions. Submissions complying with KVKK and community rules are published promptly.',
            trCtaLabel: 'Yeni İtiraf Yaz',
            enCtaLabel: 'Write Confession',
            trCtaUrl: '/tr/itiraf-et',
            enCtaUrl: '/en/write-confession',
        );

        $this->seedRecord(
            slug: 'campus-poll-and-appeal-update',
            variant: AnnouncementVariant::EMERALD,
            placement: AnnouncementPlacement::SIDEBAR,
            scope: AnnouncementPageScope::ALL,
            isPinned: false,
            isDismissible: true,
            sortOrder: 2,
            trBadge: 'YENİ ÖZELLİK',
            enBadge: 'NEW FEATURE',
            trTitle: 'Forum Anketleri ve Gelişmiş İtiraz Dilekçesi Yayında',
            enTitle: 'Forum Polls and Enhanced Appeal Petition Are Live',
            trBody: 'Artık itiraf gönderirken topluluk anketi başlatabilir, yan panelde haftalık oylamalara katılabilir ve içerik kaldırma başvurularınızı takip koduyla izleyebilirsiniz.',
            enBody: 'You can now attach community polls when submitting confessions, vote in weekly sidebar polls, and track content removal petitions with your reference code.',
            trCtaLabel: 'İtiraz & Kaldırma',
            enCtaLabel: 'Appeal & Removal',
            trCtaUrl: '/tr/itiraz-kaldirma',
            enCtaUrl: '/en/appeal-removal',
        );
    }

    private function seedRecord(
        string $slug,
        AnnouncementVariant $variant,
        AnnouncementPlacement $placement,
        AnnouncementPageScope $scope,
        bool $isPinned,
        bool $isDismissible,
        int $sortOrder,
        string $trBadge,
        string $enBadge,
        string $trTitle,
        string $enTitle,
        string $trBody,
        string $enBody,
        string $trCtaLabel,
        string $enCtaLabel,
        string $trCtaUrl,
        string $enCtaUrl,
    ): void {
        $announcement = $this->announcements->save(new Announcement([
            AnnouncementColumn::SLUG->value => $slug,
            AnnouncementColumn::VARIANT->value => $variant->value,
            AnnouncementColumn::PLACEMENT->value => $placement->value,
            AnnouncementColumn::PAGE_SCOPE->value => $scope->value,
            AnnouncementColumn::ICON_CLASS->value => $variant->defaultIcon(),
            AnnouncementColumn::IS_PINNED->value => $isPinned ? 1 : 0,
            AnnouncementColumn::IS_DISMISSIBLE->value => $isDismissible ? 1 : 0,
            AnnouncementColumn::STATUS->value => AnnouncementStatus::ACTIVE->value,
            AnnouncementColumn::SORT_ORDER->value => $sortOrder,
            AnnouncementColumn::VERSION->value => 1,
        ]));

        $id = $announcement->id() ?? 0;
        $this->translations->saveTranslation($id, Locale::TR, $trBadge, $trTitle, $trBody, $trCtaLabel, $trCtaUrl);
        $this->translations->saveTranslation($id, Locale::EN, $enBadge, $enTitle, $enBody, $enCtaLabel, $enCtaUrl);
    }

    private function seedPagebuilderSlots(LayoutService $layoutService): void
    {
        $layoutService->ensureSlotNode('confession.home.top', [
            'id' => 'n_700000000001',
            'type' => 'announcement-banner',
            'props' => [
                'title' => [Locale::TR->value => 'Kampüs Duyuru Panosu', Locale::EN->value => 'Campus Announcement Board'],
                'announcement_slug' => 'latest',
                'page_scope' => AnnouncementPageScope::ALL->value,
                'dismissible' => true,
                'limit' => 2,
            ],
            'children' => [],
        ], true);

        $layoutService->ensureSlotNode('confession.submit.top', [
            'id' => 'n_700000000002',
            'type' => 'announcement-banner',
            'props' => [
                'title' => [Locale::TR->value => 'Paylaşım Öncesi Duyuru', Locale::EN->value => 'Pre-Submission Notice'],
                'announcement_slug' => 'latest',
                'page_scope' => AnnouncementPageScope::ALL->value,
                'dismissible' => true,
                'limit' => 1,
            ],
            'children' => [],
        ], true);

        $layoutService->ensureSlotNode('confession.home.sidebar', [
            'id' => 'n_700000000003',
            'type' => 'sidebar-announcement-card',
            'props' => [
                'title' => [Locale::TR->value => 'Önemli Duyurular', Locale::EN->value => 'Important Announcements'],
                'page_scope' => AnnouncementPageScope::ALL->value,
                'limit' => 3,
            ],
            'children' => [],
        ], true);
    }
}
