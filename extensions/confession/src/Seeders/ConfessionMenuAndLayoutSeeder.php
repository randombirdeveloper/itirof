<?php

declare(strict_types=1);

namespace Extensions\Confession\Seeders;

use App\Database\SchemaBuilder;
use App\Enums\Locale;
use Extensions\Confession\Enums\ConfessionIcon;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Menu\Enums\MenuTable;
use Extensions\Menu\Services\MenuTreeService;
use Extensions\Pagebuilder\Enums\PagebuilderTable;
use Extensions\Pagebuilder\Services\LayoutService;

final class ConfessionMenuAndLayoutSeeder
{
    public function __construct(
        private readonly ?SchemaBuilder $schema = null,
        private readonly ?MenuTreeService $menuService = null,
        private readonly ?LayoutService $layoutService = null,
    ) {}

    public function seed(): void
    {
        if ($this->schema === null) {
            return;
        }

        if ($this->menuService !== null && $this->schema->hasTable(MenuTable::MENUS)) {
            $this->seedMenus($this->menuService);
        }

        if ($this->layoutService !== null && $this->schema->hasTable(PagebuilderTable::LAYOUTS)) {
            $this->seedLayouts($this->layoutService);
        }
    }

    private function seedMenus(MenuTreeService $menuService): void
    {
        foreach ($this->menuDefinitions() as $slug => $items) {
            if (is_array($items)) {
                $menuService->seedMenuIfAbsent($slug, $items);
            }
        }
    }

    private function seedLayouts(LayoutService $layoutService): void
    {
        foreach ($this->slotTrees() as $slot => $tree) {
            if (is_array($tree)) {
                $layoutService->seedPublishedSlotIfAbsent($slot, $tree, 'Initial confession default theme layout');
            }
        }
    }

    private function menuDefinitions(): array
    {
        return [
            'header-main' => [
                ['target' => ConfessionRoute::HOME->value, 'labels' => $this->t('Günlük Storyler & Akış', 'Daily Stories & Feed')],
                ['target' => ConfessionRoute::SUBMIT->value, 'labels' => $this->t('İtiraf Et', 'Write Confession')],
                ['target' => ConfessionRoute::APPEAL->value, 'labels' => $this->t('İtiraz & Uyarı', 'Appeal & Notice')],
                ['target' => ConfessionRoute::KVKK->value, 'labels' => $this->t('KVKK', 'Privacy & KVKK')],
            ],
            'footer-sections' => [
                ['target' => ConfessionRoute::HOME->value, 'labels' => $this->t('Son İtiraflar & Storyler', 'Recent Confessions & Stories')],
                ['target' => ConfessionRoute::SUBMIT->value, 'labels' => $this->t('Yeni İtiraf Gönder', 'Submit a Confession')],
                ['target' => ConfessionRoute::APPEAL->value, 'labels' => $this->t('İtiraz & Uyar-Kaldır', 'Appeal & Takedown')],
            ],
            'footer-legal' => [
                ['target' => ConfessionRoute::KVKK->value, 'labels' => $this->t('KVKK Aydınlatma Metni', 'KVKK Privacy Notice')],
                ['target' => ConfessionRoute::APPEAL->value, 'labels' => $this->t('Uyar-Kaldır Başvuru Formu', 'Takedown Request Form')],
            ],
            'footer-contact' => [
                ['target' => ConfessionRoute::APPEAL->value, 'labels' => $this->t('İçerik Kaldırma Talebi', 'Content Removal Request')],
            ],
        ];
    }

    private function slotTrees(): array
    {
        return [
            'confession.home.top' => [
                $this->node('n_100000000001', 'editorial-hero', [
                    'eyebrow' => $this->t('KAMPÜS İTİRAF & GÜNLÜK PANOSU', 'CAMPUS CONFESSION & DAILY BOARD'),
                    'title' => $this->t('Söylenmemiş ne varsa, burada.', 'Everything left unspoken is right here.'),
                    'description' => $this->t('Adını yazmadan anlat. Amfide, kütüphanede veya nöbette yarım kalan sözünü paylaş; okuyanlar kim olduğunu bilmez ama ne hissettiğini bilir.', 'Tell your story without writing your name. Share the words left unfinished in the lecture hall, library, or night shift.'),
                    'primary_label' => $this->t('İtiraf Yaz', 'Write Confession'),
                    'primary_href' => '#confession-composer',
                    'secondary_label' => $this->t('Akışı Oku', 'Read Feed'),
                    'secondary_href' => '#confession-feed',
                ]),
                $this->node('n_100000000002', 'story-stage', [
                    'title' => $this->t('Günlük Storyler', 'Daily Stories'),
                    'subtitle' => $this->t('', ''),
                    'playlist_title' => $this->t('Bugün, 24 Ekim', 'Today, Oct 24'),
                    'limit' => 5,
                    'duration_ms' => 6500,
                ]),
            ],
            'confession.home.main' => [
                $this->node('n_100000000003', 'confession-feed', [
                    'title' => $this->t('Son İtiraflar', 'Recent Confessions'),
                    'subtitle' => $this->t('Kampüs akışındaki moderasyon onaylı paylaşımlar', 'Moderated campus confessions'),
                    'category_slug' => 'all',
                    'per_page' => 10,
                ]),
                $this->node('n_100000000004', 'confession-composer', [
                    'title' => $this->t('Aklındaki ne varsa, yaz.', 'Write whatever is on your mind.'),
                    'description' => $this->t('Kimliğin kaydedilmez. Kategori ve etiket seçerek amfide, kütüphanede, kayıp eşyada veya nöbette yarım kalan sözünü anonim paylaş.', 'Your identity is never recorded. Choose a category and tag to anonymously share what happened in the lecture hall, library, or shift.'),
                    'placeholder' => $this->t('İtirafını buraya yaz...', 'Write your confession here...'),
                    'submit_label' => $this->t('Anonim Gönder', 'Post Anonymously'),
                ]),
                $this->node('n_100000000005', 'faq-accordion', [
                    'title' => $this->t('Sıkça Sorulan Sorular & Pano İlkeleri', 'Frequently Asked Questions & Board Rules'),
                    'subtitle' => $this->t('', ''),
                    'group_key' => 'home',
                    'limit' => 10,
                ]),
            ],
            'confession.home.sidebar' => [
                $this->node('n_100000000006', 'sidebar-categories', ['title' => $this->t('Kategoriler', 'Categories')]),
                $this->node('n_100000000007', 'sidebar-tags', ['title' => $this->t('Popüler Etiketler', 'Popular Tags'), 'limit' => 8]),
                $this->node('n_100000000008', 'sidebar-popular', ['title' => $this->t('Popüler İtiraflar', 'Popular Confessions'), 'limit' => 4]),
                $this->node('n_100000000009', 'sidebar-recent-comments', ['title' => $this->t('Son Yorumlar', 'Recent Comments'), 'limit' => 4]),
            ],
            'confession.submit.top' => [
                $this->node('n_500000000001', 'editorial-hero', [
                    'eyebrow' => $this->t('SIFIR IP · %100 ANONİM PAYLAŞIM MERKEZİ', 'ZERO-IP · 100% ANONYMOUS SUBMISSION STUDIO'),
                    'title' => $this->t('Yeni İtiraf & Topluluk Anketi Oluştur', 'Write a Confession & Attach a Community Poll'),
                    'description' => $this->t('Kimliğin veya IP adresin kaydedilmeden kampüs gündemine not düş, istersen paylaşımına çok seçenekli bir topluluk anketi ekle.', 'Share your story on the campus board with zero IP logging, and optionally attach an interactive community poll to your post.'),
                    'primary_label' => $this->t('Formu Doldur', 'Fill Submission Form'),
                    'primary_href' => '#confession-composer',
                    'secondary_label' => $this->t('Kuralları İncele', 'Review Board Rules'),
                    'secondary_href' => '#faq',
                ]),
            ],
            'confession.submit.main' => [
                $this->node('n_500000000002', 'confession-composer', [
                    'title' => $this->t('Anonim İtiraf & Anket Gönderim Formu', 'Anonymous Confession & Poll Submission Form'),
                    'description' => $this->t('Kategori, dönem bilgisi ve başlık seçerek itirafını yaz. Dilersen aynı form içinden topluluk oylamasına açılacak bir anket de ekleyebilirsin.', 'Choose a category, year/role, and topic to submit your confession. You can also attach a poll directly from this form.'),
                    'placeholder' => $this->t('Amfide, kütüphanede veya nöbette anlatmak istediğin ne varsa buraya yaz...', 'Write what happened in the lecture hall, library, or shift...'),
                    'submit_label' => $this->t('Anonim Yayınla', 'Publish Anonymously'),
                ]),
                $this->node('n_500000000003', 'faq-accordion', [
                    'title' => $this->t('Paylaşım Kuralları & Gizlilik Güvencesi', 'Submission Rules & Privacy Guarantee'),
                    'subtitle' => $this->t('', ''),
                    'group_key' => 'home',
                    'limit' => 6,
                ]),
            ],
            'confession.submit.sidebar' => [
                $this->node('n_500000000004', 'sidebar-info-card', [
                    'title' => $this->t('Anonimlik ve Moderasyon İlkeleri', 'Anonymity & Moderation Principles'),
                    'body' => $this->t('Paylaşımlarda açık isim, telefon numarası veya hasta mahremiyetini ihlal eden bilgiler yer alamaz.', 'Posts must not include full names, phone numbers, or patient-identifying clinical details.'),
                    'cta_label' => $this->t('KVKK Metnini Oku', 'Read KVKK Notice'),
                    'cta_href' => $this->t('/tr/kvkk-aydinlatma#kvkk-matrix', '/en/privacy-kvkk#kvkk-matrix'),
                ]),
                $this->node('n_500000000005', 'sidebar-categories', ['title' => $this->t('Kategoriler', 'Categories')]),
                $this->node('n_500000000006', 'sidebar-tags', ['title' => $this->t('Popüler Etiketler', 'Popular Tags'), 'limit' => 8]),
            ],
            'confession.detail.main' => [
                $this->node('n_200000000001', 'confession-detail-card', ['title' => $this->t('İtiraf Detayı', 'Confession Detail')]),
                $this->node('n_200000000002', 'comment-thread', [
                    'title' => $this->t('Kampüs Yorumları', 'Campus Comments'),
                    'placeholder' => $this->t('Bu itirafa anonim bir yorum bırak...', 'Leave an anonymous comment on this confession...'),
                    'submit_label' => $this->t('Yorum Gönder', 'Post Comment'),
                ]),
            ],
            'confession.detail.sidebar' => [
                $this->node('n_200000000003', 'reputation-summary', [
                    'title' => $this->t('İtibar & Etkileşim Künyesi', 'Reputation & Engagement'),
                    'trust_note' => $this->t('%98 Kampüs Onaylı · Topluluk kurallarına uygun', '98% Campus Verified · Complies with community rules'),
                ]),
                $this->node('n_200000000004', 'related-confessions', ['title' => $this->t('Diğer İtirafları İncele', 'Explore Other Confessions'), 'limit' => 3]),
            ],
            'confession.appeal.top' => [
                $this->node('n_300000000001', 'editorial-hero', [
                    'eyebrow' => $this->t('5651 SAYILI KANUN · UYAR-KALDIR & TOPLULUK GÜVENLİĞİ', 'LAW NO. 5651 · NOTICE-AND-TAKEDOWN & COMMUNITY SAFETY'),
                    'title' => $this->t('İtiraz, Uyarı ve Kaldırma Merkezi', 'Appeal, Notice and Takedown Center'),
                    'description' => $this->t('Anonimlik, başkasının kişilik haklarını veya hasta mahremiyetini ihlal etme özgürlüğü değildir. Hukuka, kampüs etiğine veya gizliliğe aykırı her içerik için doğrudan kaldırma talebi oluşturabilirsiniz.', 'Anonymity is not the freedom to violate personal rights or privacy. You can submit a direct removal request for any content violating campus ethics or privacy.'),
                    'primary_label' => $this->t('İtiraz Başvurusu Yap', 'Submit Appeal'),
                    'primary_href' => '#appeal-form',
                    'secondary_label' => $this->t('Uyarı İlkelerini Oku', 'Read Guidelines'),
                    'secondary_href' => '#faq',
                ]),
                $this->node('n_300000000002', 'process-steps', [
                    'title' => $this->t('Uyar-Kaldır İşleyiş Adımları', 'Notice-and-Takedown Process Steps'),
                    'step1_title' => $this->t('İtiraf No ile Başvuru', 'Apply with Serial Code'),
                    'step1_desc' => $this->t('İlgili paylaşımın sağ üstündeki #2418 benzeri kayıt numarasını ve ihlal gerekçesini aşağıdaki formdan iletin.', 'Submit the serial number like #2418 at the top right of the post and the ground for violation via the form below.'),
                    'step2_title' => $this->t('Öncelikli Moderasyon', 'Priority Moderation'),
                    'step2_desc' => $this->t('Kişisel veri, isim ifşası veya mahremiyet içeren bildirimlerde ilgili içerik inceleme tamamlanana kadar askıya alınır.', 'Posts reported for personal data exposure or privacy violations are suspended pending review.'),
                    'step3_title' => $this->t('Kalıcı Kaldırma (<= 24 Saat)', 'Permanent Removal (<= 24h)'),
                    'step3_desc' => $this->t('Uyar-Kaldır ilkesi gereği haklı bulunan başvurular en geç 24 saat içinde yayından kalıcı olarak silinir.', 'Valid takedown requests are permanently removed within at most 24 hours.'),
                ]),
            ],
            'confession.appeal.main' => [
                $this->node('n_300000000003', 'callout-banner', [
                    'title' => $this->t('Kampüs ve Hastane Mahremiyeti Kırmızı Çizgimizdir', 'Campus and Clinical Privacy Is Our Red Line'),
                    'body' => $this->t('Poliklinik, servis veya nöbet anılarında hasta kimliğini belli edecek detay paylaşmak; öğretim üyelerini, asistanları veya öğrencileri açık isim ya da telefon numarasıyla hedef göstermek kesinlikle yasaktır.', 'Sharing patient-identifying details in clinical stories or targeting faculty, residents, or students with full names or phone numbers is strictly prohibited.'),
                    'variant' => 'crimson',
                    'icon' => ConfessionIcon::SHIELD_HALVED->value,
                ]),
                $this->node('n_300000000004', 'appeal-form', [
                    'title' => $this->t('İçerik İtiraz & Kaldırma Talep Formu', 'Official Content Removal Form'),
                    'subtitle' => $this->t('Hızlı işlem için ilgili itiraf numarasını (#2418 gibi) eksiksiz doldurun.', 'Please enter the relevant serial code (#2418) accurately.'),
                    'submit_label' => $this->t('Başvuruyu Gönder', 'Submit Official Appeal'),
                ]),
                $this->node('n_300000000005', 'faq-accordion', [
                    'title' => $this->t('Moderasyon, Uyarı ve İtiraz Rehberi', 'Moderation, Notice & Appeal Guide'),
                    'subtitle' => $this->t('5651 sayılı kanun ve KVKK kapsamındaki haklarınız', 'Your rights under Law No. 5651 and KVKK'),
                    'group_key' => 'appeal',
                    'limit' => 10,
                ]),
            ],
            'confession.appeal.sidebar' => [
                $this->node('n_300000000006', 'sidebar-info-card', [
                    'title' => $this->t('Ortalama İnceleme Süresi: 2 - 6 Saat', 'Average Review Time: 2 - 6 Hours'),
                    'body' => $this->t('Acil mahremiyet bildirimleri öncelikli olarak sonuçlandırılır ve takip kodu ile kayıt altına alınır.', 'Urgent privacy reports are resolved with priority and logged with a tracking code.'),
                    'cta_label' => $this->t('Başvuru Formuna Geç', 'Go to Appeal Form'),
                    'cta_href' => '#appeal-form',
                ]),
            ],
            'confession.kvkk.top' => [
                $this->node('n_400000000001', 'editorial-hero', [
                    'eyebrow' => $this->t('6698 SAYILI KANUN · VERİ MİNİMİZASYONU & ANONİMLİK', 'LAW NO. 6698 · DATA MINIMIZATION & ANONYMITY'),
                    'title' => $this->t('KVKK Aydınlatma Metni ve Gizlilik Politikası', 'KVKK Privacy Notice & Data Security'),
                    'description' => $this->t('Platformumuz, kullanıcılarından üyelik, ad-soyad veya telefon numarası talep etmeden çalışan anonim bir kampüs panosudur.', 'Our platform is an anonymous campus board operating without requesting membership, full names, or phone numbers.'),
                    'primary_label' => $this->t('Veri Tablosunu Gör', 'Inspect Data Matrix'),
                    'primary_href' => '#kvkk-matrix',
                    'secondary_label' => $this->t('Kaldırma / Başvuru Formu', 'Content Removal Request'),
                    'secondary_href' => $this->t('/tr/itiraz-kaldirma#appeal-form', '/en/appeal-removal#appeal-form'),
                ]),
            ],
            'confession.kvkk.main' => [
                $this->node('n_400000000002', 'callout-banner', [
                    'title' => $this->t('Sıfır Üyelik & Tasarımda Anonimlik Prensibi', 'Zero-Membership & Privacy by Design'),
                    'body' => $this->t('Platformda hesap oluşturma, şifre belirleme veya profil fotoğrafı yükleme özelliği bulunmaz; ham IP adresleri açık metin olarak saklanmaz.', 'There is no account creation, password, or profile photo upload; raw IP addresses are never stored in plain text.'),
                    'variant' => 'navy',
                    'icon' => ConfessionIcon::LOCK->value,
                ]),
                $this->node('n_400000000003', 'kvkk-data-matrix', [
                    'title' => $this->t('Özet: Ne Kaydedilir, Ne Kaydedilmez?', 'Data Category, Purpose & Retention Matrix'),
                ]),
                $this->node('n_400000000004', 'faq-accordion', [
                    'title' => $this->t('6698 Sayılı KVKK Kapsamında Detaylı Maddeler', 'KVKK & Data Security Articles'),
                    'subtitle' => $this->t('Sıfır üyelik prensibi ve veri güvenliği ilkelerimiz', 'Our zero-membership principle and data security rules'),
                    'group_key' => 'kvkk',
                    'limit' => 10,
                ]),
            ],
            'confession.kvkk.sidebar' => [
                $this->node('n_400000000005', 'sidebar-info-card', [
                    'title' => $this->t('İçerik Kaldırma veya Veri Silme', 'Content Removal or Data Deletion'),
                    'body' => $this->t('Bir itirafta kişisel verinizin yer aldığını düşünüyorsanız 24 saat içinde işlem yapılan başvuru ekranımızı kullanın.', 'If you believe personal data appears in a confession, use our 24-hour appeal form.'),
                    'cta_label' => $this->t('Başvuru Merkezi', 'Appeal Center'),
                    'cta_href' => $this->t('/tr/itiraz-kaldirma#appeal-form', '/en/appeal-removal#appeal-form'),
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
