<?php

declare(strict_types=1);

namespace Extensions\Report\Seeders;

use App\Contracts\SeederInterface;
use App\Enums\Locale;
use Extensions\Report\DTO\Request\StoreReportCategoryRequest;
use Extensions\Report\Repositories\ReportSettingRepository;
use Extensions\Report\Services\ReportService;

final readonly class ReportDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private ReportSettingRepository $settings = new ReportSettingRepository(),
        private ReportService $service = new ReportService(),
    ) {}

    public function run(): void
    {
        $map = $this->settings->getMap();
        if (!isset($map['enabled'])) {
            $this->settings->upsert('enabled', '1');
        }
        if (!isset($map['auto_hide_threshold'])) {
            $this->settings->upsert('auto_hide_threshold', '3');
        }

        $defaults = [
            new StoreReportCategoryRequest(
                name_tr: 'Kişisel Veri / İfşa (KVKK)',
                name_en: 'Personal Data / Doxxing (Privacy)',
                description_tr: 'Ad soyad, telefon, iletişim bilgisi veya özel hayatın gizliliğini ihlal eden içerik.',
                description_en: 'Contains full name, phone number, contact info, or private personal data.',
                severity: 5,
                sort_order: 1,
            ),
            new StoreReportCategoryRequest(
                name_tr: 'Hakaret, Taciz veya Zorbalık',
                name_en: 'Harassment, Insult, or Bullying',
                description_tr: 'Bir kişiyi veya grubu hedef alan hakaret, tehdit veya siber zorbalık.',
                description_en: 'Targeted insult, threat, or cyberbullying against an individual or group.',
                severity: 4,
                sort_order: 2,
            ),
            new StoreReportCategoryRequest(
                name_tr: 'Müstehcen veya Uygunsuz İçerik',
                name_en: 'Obscene or Inappropriate Content',
                description_tr: 'Topluluk kurallarını aşan müstehcen, cinsel veya rahatsız edici içerik.',
                description_en: 'Obscene, explicit, or disturbing content violating community standards.',
                severity: 4,
                sort_order: 3,
            ),
            new StoreReportCategoryRequest(
                name_tr: 'Spam, Reklam veya Dolandırıcılık',
                name_en: 'Spam, Advertising, or Scam',
                description_tr: 'Ticari reklam, yasadışı bahis veya yanıltıcı bağlantı.',
                description_en: 'Commercial spam, illegal gambling promotion, or scam link.',
                severity: 2,
                sort_order: 4,
            ),
        ];

        foreach ($defaults as $item) {
            $this->service->storeCategory($item, Locale::TR);
        }
    }
}
