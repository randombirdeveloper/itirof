<?php

declare(strict_types=1);

namespace Extensions\Confession\Seeders;

use App\Database\SchemaBuilder;
use App\Entities\BaseEntity;
use App\Enums\Locale;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Menu\Entities\Menu;
use Extensions\Menu\Entities\MenuItem;
use Extensions\Menu\Entities\MenuItemTranslation;
use Extensions\Menu\Enums\MenuColumn;
use Extensions\Menu\Enums\MenuTable;
use Extensions\Menu\Enums\MenuTargetType;
use Extensions\Pagebuilder\Entities\Layout;
use Extensions\Pagebuilder\Entities\LayoutVersion;
use Extensions\Pagebuilder\Enums\PagebuilderColumn;
use Extensions\Pagebuilder\Enums\PagebuilderTable;

final class ConfessionMenuAndLayoutSeeder
{
    public function seed(): void
    {
        $schema = $this->resolveSchema();
        if ($schema === null) {
            return;
        }

        if (class_exists(Menu::class) && $schema->hasTable(MenuTable::MENUS)) {
            $this->seedMenus();
        }

        if (class_exists(Layout::class) && $schema->hasTable(PagebuilderTable::LAYOUTS)) {
            $this->seedLayouts();
        }
    }

    private function resolveSchema(): ?SchemaBuilder
    {
        try {
            return new SchemaBuilder(BaseEntity::connection());
        } catch (\Throwable) {
            return null;
        }
    }

    private function seedMenus(): void
    {
        foreach ($this->menuDefinitions() as $slug => $items) {
            if (!is_array($items) || Menu::query()->where(MenuColumn::SLUG, $slug)->first() !== null) {
                continue;
            }
            $menu = (new Menu([MenuColumn::SLUG->value => $slug]))->save();
            $menuId = $menu->id();
            if ($menuId === null) {
                continue;
            }
            foreach ($items as $position => $itemData) {
                if (!is_array($itemData)) {
                    continue;
                }
                $item = (new MenuItem([
                    MenuColumn::MENU_ID->value => $menuId,
                    MenuColumn::PARENT_ID->value => null,
                    MenuColumn::POSITION->value => (int) $position,
                    MenuColumn::TARGET_TYPE->value => MenuTargetType::ROUTE,
                    MenuColumn::TARGET_VALUE->value => is_string($itemData['target'] ?? null) ? $itemData['target'] : '',
                ]))->save();
                $itemId = $item->id();
                $labels = is_array($itemData['labels'] ?? null) ? $itemData['labels'] : [];
                if ($itemId === null) {
                    continue;
                }
                foreach ($labels as $locale => $label) {
                    if (is_string($locale) && is_string($label)) {
                        (new MenuItemTranslation([
                            MenuColumn::ITEM_ID->value => $itemId,
                            MenuColumn::LOCALE->value => $locale,
                            MenuColumn::LABEL->value => $label,
                        ]))->save();
                    }
                }
            }
        }
    }

    private function seedLayouts(): void
    {
        foreach ($this->slotTrees() as $slot => $tree) {
            if (Layout::query()->where(PagebuilderColumn::SLOT, $slot)->first() !== null) {
                continue;
            }
            $encoded = (string) json_encode($tree, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $layout = (new Layout([
                PagebuilderColumn::SLOT->value => $slot,
                PagebuilderColumn::DRAFT_TREE->value => $encoded,
                PagebuilderColumn::PUBLISHED_VERSION_ID->value => null,
                PagebuilderColumn::VERSION->value => 1,
            ]))->save();
            $layoutId = $layout->id();
            if ($layoutId === null) {
                continue;
            }
            $version = (new LayoutVersion([
                PagebuilderColumn::LAYOUT_ID->value => $layoutId,
                PagebuilderColumn::VERSION_NO->value => 1,
                PagebuilderColumn::TREE->value => $encoded,
                PagebuilderColumn::CREATED_BY->value => 0,
                PagebuilderColumn::NOTE->value => 'Initial confession default theme layout',
            ]))->save();
            $layout->update([PagebuilderColumn::PUBLISHED_VERSION_ID->value => $version->id()]);
        }
    }

    private function menuDefinitions(): array
    {
        return [
            'header-main' => [
                ['target' => ConfessionRoute::HOME->value, 'labels' => $this->t('İtiraflar', 'Confessions')],
                ['target' => ConfessionRoute::APPEAL->value, 'labels' => $this->t('İtiraz & Kaldırma', 'Appeal & Removal')],
                ['target' => ConfessionRoute::KVKK->value, 'labels' => $this->t('KVKK & Gizlilik', 'Privacy & KVKK')],
            ],
            'footer-sections' => [
                ['target' => ConfessionRoute::HOME->value, 'labels' => $this->t('Canlı İtiraf Akışı', 'Live Confession Feed')],
                ['target' => ConfessionRoute::APPEAL->value, 'labels' => $this->t('İçerik Kaldırma Merkezi', 'Content Removal Center')],
            ],
            'footer-legal' => [
                ['target' => ConfessionRoute::KVKK->value, 'labels' => $this->t('KVKK Aydınlatma Metni', 'KVKK Privacy Notice')],
                ['target' => ConfessionRoute::APPEAL->value, 'labels' => $this->t('Hukuki Başvuru Formu', 'Legal Appeal Form')],
            ],
            'footer-contact' => [
                ['target' => ConfessionRoute::APPEAL->value, 'labels' => $this->t('Resmi Başvuru Kanalı', 'Official Appeal Channel')],
            ],
        ];
    }

    private function slotTrees(): array
    {
        return [
            'confession.home.top' => [
                $this->node('n_100000000001', 'editorial-hero', [
                    'eyebrow' => $this->t('SEKTÖRÜN FISILTI GAZETESİ · %100 ANONİM', 'THE INDUSTRY WHISPER GAZETTE · 100% ANONYMOUS'),
                    'title' => $this->t('Toplantı odalarında konuşulamayan gerçekler burada konuşuluyor.', 'Truths unspoken in boardrooms are shared right here.'),
                    'description' => $this->t('Ajans dünyasından yazılım ekiplerine kadar doğrulanmış sektör çalışanlarının anonim deneyim, maaş ve kültür paylaşımları.', 'Anonymous experiences, compensation insights, and workplace culture stories from verified industry professionals.'),
                    'primary_label' => $this->t('Anonim İtiraf Yaz', 'Write Anonymous Confession'),
                    'primary_href' => '#confession-composer',
                    'secondary_label' => $this->t('Vitrin Akışını İncele', 'Explore Showcase Feed'),
                    'secondary_href' => '#confession-feed',
                ]),
                $this->node('n_100000000002', 'story-stage', [
                    'title' => $this->t('Vitrin Hikayeleri', 'Featured Stories'),
                    'subtitle' => $this->t('Editör seçkisi ve haftanın en çok tartışılan başlıkları', 'Editorial picks and most discussed topics of the week'),
                    'playlist_title' => $this->t('Sıradaki Hikayeler', 'Up Next in Queue'),
                    'limit' => 5,
                    'duration_ms' => 6500,
                ]),
            ],
            'confession.home.main' => [
                $this->node('n_100000000003', 'confession-feed', [
                    'title' => $this->t('Canlı İtiraf Akışı', 'Live Confession Feed'),
                    'subtitle' => $this->t('Moderasyon onayından geçmiş en güncel sektör paylaşımları', 'Latest moderated industry confessions'),
                    'category_slug' => 'all',
                    'per_page' => 10,
                ]),
                $this->node('n_100000000004', 'confession-composer', [
                    'title' => $this->t('Yeni Anonim İtiraf Gönder', 'Submit New Anonymous Confession'),
                    'description' => $this->t('Kişisel isim, telefon veya doğrudan hedef gösteren veriler otomatik maskelenir.', 'Personal names, phone numbers, or direct doxxing details are automatically masked.'),
                    'placeholder' => $this->t('Sektörde yaşadığın deneyimi anonim olarak anlat...', 'Share your industry experience anonymously...'),
                    'submit_label' => $this->t('Anonim Olarak Yayınla', 'Publish Anonymously'),
                ]),
                $this->node('n_100000000005', 'faq-accordion', [
                    'title' => $this->t('Sıkça Sorulan Sorular', 'Frequently Asked Questions'),
                    'subtitle' => $this->t('Anonimlik, sıfır-kayıt mimarisi ve moderasyon ilkeleri', 'Anonymity, zero-log architecture, and moderation principles'),
                    'group_key' => 'home',
                    'limit' => 10,
                ]),
            ],
            'confession.home.sidebar' => [
                $this->node('n_100000000006', 'sidebar-categories', ['title' => $this->t('Sektör Kategorileri', 'Industry Categories')]),
                $this->node('n_100000000007', 'sidebar-tags', ['title' => $this->t('Gündem Etiketleri', 'Trending Tags'), 'limit' => 8]),
                $this->node('n_100000000008', 'sidebar-popular', ['title' => $this->t('En Çok Konuşulanlar', 'Most Discussed'), 'limit' => 4]),
                $this->node('n_100000000009', 'sidebar-recent-comments', ['title' => $this->t('Son Yorumlar', 'Recent Comments'), 'limit' => 4]),
            ],
            'confession.detail.main' => [
                $this->node('n_200000000001', 'confession-detail-card', ['title' => $this->t('İtiraf Kaydı', 'Confession Record')]),
                $this->node('n_200000000002', 'comment-thread', [
                    'title' => $this->t('Sektör Tartışması', 'Industry Discussion'),
                    'placeholder' => $this->t('Katkınızı veya deneyiminizi anonim olarak yazın...', 'Write your contribution or experience anonymously...'),
                    'submit_label' => $this->t('Anonim Yorum Gönder', 'Post Anonymous Comment'),
                ]),
            ],
            'confession.detail.sidebar' => [
                $this->node('n_200000000003', 'reputation-summary', [
                    'title' => $this->t('Topluluk Güven Endeksi', 'Community Trust Index'),
                    'trust_note' => $this->t('Yüksek etkileşim alan kayıtlar bağımsız moderasyon denetimindedir.', 'High-engagement records are audited by independent moderation.'),
                ]),
                $this->node('n_200000000004', 'related-confessions', ['title' => $this->t('Benzer İtiraflar', 'Related Confessions'), 'limit' => 3]),
            ],
            'confession.appeal.top' => [
                $this->node('n_300000000001', 'editorial-hero', [
                    'eyebrow' => $this->t('HUKUKİ BAŞVURU & İÇERİK KALDIRMA MERKEZİ', 'LEGAL APPEAL & CONTENT REMOVAL CENTER'),
                    'title' => $this->t('Kişilik Hakları ve KVKK Başvuru Süreci', 'Personality Rights & KVKK Appeal Process'),
                    'description' => $this->t('Seri kodu ile iletilen tüm kaldırma talepleri hukuk ve moderasyon ekibimiz tarafından en geç 24 saat içinde sonuçlandırılır.', 'All removal requests submitted with a serial code are resolved within 24 hours by our legal and moderation team.'),
                    'primary_label' => $this->t('Başvuru Formuna Geç', 'Go to Appeal Form'),
                    'primary_href' => '#appeal-form',
                    'secondary_label' => $this->t('KVKK Metnini İncele', 'Read KVKK Notice'),
                    'secondary_href' => '#faq',
                ]),
                $this->node('n_300000000002', 'process-steps', [
                    'title' => $this->t('Başvuru Değerlendirme Adımları', 'Appeal Evaluation Steps'),
                    'step1_title' => $this->t('Seri Kod Tespiti', 'Serial Code Identification'),
                    'step1_desc' => $this->t('İlgili içeriğin #ITF seri kodunu ve ihlal gerekçesini form üzerinden bildirin.', 'Submit the #ITF serial code of the content and the legal ground via the form.'),
                    'step2_title' => $this->t('Ön İnceleme ve Maskeleme', 'Pre-Review & Masking'),
                    'step2_desc' => $this->t('Kişisel veri şüphesi taşıyan kayıtlar inceleme süresince geçici olarak gizlenir.', 'Records suspected of containing personal data are temporarily masked during review.'),
                    'step3_title' => $this->t('Kesin Sonuç Bildirimi', 'Final Resolution Notice'),
                    'step3_desc' => $this->t('24 saat içinde takip kodunuzla birlikte resmi karar e-posta adresinize iletilir.', 'Within 24 hours, the official decision is sent to your email with your tracking code.'),
                ]),
            ],
            'confession.appeal.main' => [
                $this->node('n_300000000003', 'callout-banner', [
                    'title' => $this->t('Öncelikli KVKK Koruma Garantisi', 'Priority KVKK Protection Guarantee'),
                    'body' => $this->t('Açık kimlik, telefon veya özel hayatın gizliliğini ihlal eden içerikler mahkeme kararı beklenmeksizin derhal yayından kaldırılır.', 'Content exposing real identities, phone numbers, or private life is removed immediately without waiting for a court order.'),
                    'variant' => 'crimson',
                    'icon' => 'icon-shield',
                ]),
                $this->node('n_300000000004', 'appeal-form', [
                    'title' => $this->t('Resmi İçerik Kaldırma Formu', 'Official Content Removal Form'),
                    'subtitle' => $this->t('Lütfen ilgili seri kodunu (#ITF-...) eksiksiz giriniz.', 'Please enter the relevant serial code (#ITF-...) accurately.'),
                    'submit_label' => $this->t('Resmi Başvuruyu Gönder', 'Submit Official Appeal'),
                ]),
                $this->node('n_300000000005', 'faq-accordion', [
                    'title' => $this->t('Hukuki Süreç Hakkında Sorular', 'Legal Process FAQ'),
                    'subtitle' => $this->t('5651 sayılı kanun ve KVKK kapsamındaki haklarınız', 'Your rights under Law No. 5651 and KVKK'),
                    'group_key' => 'appeal',
                    'limit' => 10,
                ]),
            ],
            'confession.appeal.sidebar' => [
                $this->node('n_300000000006', 'sidebar-info-card', [
                    'title' => $this->t('SLA Yanıt Süresi: < 24 Saat', 'SLA Response Time: < 24 Hours'),
                    'body' => $this->t('Tüm başvurular zaman damgalı takip kodu ile kayıt altına alınır.', 'All appeals are recorded with a timestamped tracking code.'),
                    'cta_label' => $this->t('KVKK Matrisini Gör', 'View KVKK Matrix'),
                    'cta_href' => '#appeal-form',
                ]),
            ],
            'confession.kvkk.top' => [
                $this->node('n_400000000001', 'editorial-hero', [
                    'eyebrow' => $this->t('6698 SAYILI KVKK & SIFIR-KAYIT MİMARİSİ', 'LAW NO. 6698 KVKK & ZERO-LOG ARCHITECTURE'),
                    'title' => $this->t('KVKK Aydınlatma Metni ve Veri Güvenliği', 'KVKK Privacy Notice & Data Security'),
                    'description' => $this->t('Platformumuzda hangi teknik verilerin işlendiği, saklama süreleri ve kriptografik anonimlik standartlarımız şeffaf biçimde sunulmaktadır.', 'Transparent overview of processed technical data, retention periods, and our cryptographic anonymity standards.'),
                    'primary_label' => $this->t('Veri Matrisini İncele', 'Inspect Data Matrix'),
                    'primary_href' => '#kvkk-matrix',
                    'secondary_label' => $this->t('İçerik Kaldırma Talebi', 'Content Removal Request'),
                    'secondary_href' => '#faq',
                ]),
            ],
            'confession.kvkk.main' => [
                $this->node('n_400000000002', 'callout-banner', [
                    'title' => $this->t('Sıfır-Kayıt (Zero-Log) Taahhüdü', 'Zero-Log Commitment'),
                    'body' => $this->t('İtiraf göndericilerinin ham IP adresleri veritabanına asla yazılmaz; yalnızca tek yönlü kriptografik özet (hash) ile hız sınırlaması uygulanır.', 'Raw IP addresses of confession authors are never written to disk; only one-way cryptographic hashes are used for rate limiting.'),
                    'variant' => 'navy',
                    'icon' => 'icon-lock',
                ]),
                $this->node('n_400000000003', 'kvkk-data-matrix', [
                    'title' => $this->t('Veri Kategorisi, İşleme Amacı ve Saklama Süresi Matrisi', 'Data Category, Purpose & Retention Matrix'),
                ]),
                $this->node('n_400000000004', 'faq-accordion', [
                    'title' => $this->t('KVKK ve Veri Güvenliği SSS', 'KVKK & Data Security FAQ'),
                    'subtitle' => $this->t('Teknik güvenlik önlemlerimiz hakkında sıkça sorulan sorular', 'Frequently asked questions about our technical security measures'),
                    'group_key' => 'kvkk',
                    'limit' => 10,
                ]),
            ],
            'confession.kvkk.sidebar' => [
                $this->node('n_400000000005', 'sidebar-info-card', [
                    'title' => $this->t('Resmi Veri Sorumlusu İletişimi', 'Data Controller Contact'),
                    'body' => $this->t('KVKK Madde 11 kapsamındaki bilgi ve silme taleplerinizi resmi başvuru formumuz üzerinden iletebilirsiniz.', 'Submit your information and deletion requests under KVKK Article 11 via our official appeal form.'),
                    'cta_label' => $this->t('Başvuru Merkezi', 'Appeal Center'),
                    'cta_href' => '#kvkk-matrix',
                ]),
            ],
        ];
    }

    private function t(string $tr, string $en): array
    {
        return [Locale::TR->value => $tr, Locale::EN->value => $en];
    }

    private function node(string $id, string $type, array $props, array $children = []): array
    {
        return ['id' => $id, 'type' => $type, 'props' => $props, 'children' => $children];
    }
}
