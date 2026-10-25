<?php

declare(strict_types=1);

namespace Extensions\Confession\Seeders;

use App\Entities\BaseEntity;
use Extensions\Confession\Entities\Comment;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Entities\Tag;
use Extensions\Confession\Enums\CommentStatus;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionStatus;
use Extensions\Confession\Enums\PopularPeriod;
use Extensions\Confession\Enums\StoryMood;
use Extensions\Confession\Repositories\CommentRepository;
use Extensions\Confession\Repositories\ConfessionRepository;
use Extensions\Confession\Repositories\ConfessionTagRepository;

final class ConfessionContentSeeder
{
    public function __construct(
        private readonly ConfessionRepository $confessions = new ConfessionRepository(),
        private readonly ConfessionTagRepository $confessionTags = new ConfessionTagRepository(),
        private readonly CommentRepository $comments = new CommentRepository(),
    ) {}

    public function seed(array $categories, array $roles, array $tags): void
    {
        $confessions = $this->seedConfessions($categories, $roles, $tags);
        $first = $confessions[0] ?? null;
        $this->seedComments($first instanceof Confession ? $first : null);
    }

    private function seedConfessions(array $categories, array $roles, array $tags): array
    {
        $catReturns = $this->entityId($categories, 'musteri-iadeleri');
        $catMarket = $this->entityId($categories, 'pazaryeri-komisyon');
        $catCargo = $this->entityId($categories, 'kargo-lojistik');
        $catWarehouse = $this->entityId($categories, 'depo-operasyon');
        $catAds = $this->entityId($categories, 'reklam-algoritma');

        $roleSeller = $this->entityId($roles, 'pazaryeri-saticisi');
        $roleSpec = $this->entityId($roles, 'kategori-uzmani');
        $roleWare = $this->entityId($roles, 'depo-sorumlusu');
        $roleCourier = $this->entityId($roles, 'kurye-operasyon');

        $rows = [
            [
                '#8492', 'itiraf-8492-kullanilmis-abiye-iadesi', $catReturns, $roleSeller, 'TekstilSatıcısı_34',
                'Düğünde giyilip parfüm kokusuyla iade edilen abiye vakası',
                'Müşteri "bedeni olmadı" diyerek 14. günün sonunda abiyeyi geri gönderdi; cebinden düğün davetiyesi ve konfeti çıktı.',
                "Müşteri 'bedeni olmadı' diyerek 14. günün sonunda abiyeyi geri gönderdi. Paketi açtığımızda hem yoğun parfüm kokusu vardı hem de çantanın iç gözünden düğün davetiyesi ve altın konfeti parçaları çıktı.\n\nİade reddi için kamera kaydıyla birlikte talep açtık ama otomatik onay mekanizması saniyeler içinde müşteriyi haklı buldu. Kuru temizleme maliyetini yine sineye çektik.",
                1, StoryMood::WARM->value, 'icon-shirt', 1, 1, PopularPeriod::TODAY->value, 1840, 342, 3, 28,
                ['iade-paketi', 'kampanya-gecesi'],
            ],
            [
                '#8491', 'itiraf-8491-kampanya-gecesi-buybox-botu', $catMarket, $roleSpec, 'GeceVardiyası_06',
                'Saat 03:15’te kuruş kuruş fiyat kıran rakip botla sabahladık',
                'Gece 03:00’te fiyatı 1 kuruş indirdim, 4 saniye sonra rakip mağaza 2 kuruş indirdi; meğer kendi yan mağazamızın botuymuş.',
                "Büyük Kasım kampanyasında gece 03:00’te buybox’ı almak için fiyatı 1 kuruş indirdim. 4 saniye sonra rakip mağaza 2 kuruş indirdi. Sabaha kadar 40 kez fiyat güncelledik.\n\nSabah ofiste ortaya çıktı ki o rakip mağaza bizim ortağın açtığı ikinci hesapmış ve iki tarafın otomatik fiyatlandırma botu birbirini zararına satışa kadar indirmiş.",
                1, StoryMood::LAVENDER->value, 'icon-robot', 0, 1, PopularPeriod::TODAY->value, 1290, 278, 12, 19,
                ['buybox-savasi', 'kampanya-gecesi'],
            ],
            [
                '#8490', 'itiraf-8490-kulaklik-kutusu-12-desi', $catCargo, $roleWare, 'DepoŞefi_35',
                'Küçücük kulaklık kutusuna 12 desi yazılan efsane şube ölçümü',
                'Avuç içi kadar kutu şube bandında yanındaki çamaşır sepetiyle beraber ölçülmüş; faturada 12 desi görünce gözlerime inanamadım.',
                "Avuç içi kadar kablosuz kulaklık kutusuna kargo mutabakat faturasında 12 desi yazılmış. İtiraz ettik, şube kamera görüntüsünde bizim kutunun bandın üzerindeki dev çamaşır sepetinin üstünde geçtiği ve lazerin ikisini tek paket saydığı ortaya çıktı.",
                1, StoryMood::SAGE->value, 'icon-box-open', 0, 0, PopularPeriod::WEEK->value, 980, 214, 9, 14,
                ['desi-farki', 'kargo-subesi'],
            ],
            [
                '#8489', 'itiraf-8489-sponsorlu-reklam-butcesi', $catAds, $roleSeller, 'PerformansUzmanı',
                'Kendi marka kelimemize tıklamaktan reklam bütçesini öğlen bitirdik',
                'Ajans geniş eşleme açmayı unutmuş, kendi ekip arkadaşlarımız ürün kontrolü yaparken günlük bütçenin yarısını tüketmiş.',
                "Yeni açtığımız mağazada ürünlerimiz ilk sırada çıkıyor mu diye ofisteki 8 kişi sabahtan öğlene kadar aratıp sponsorlu ilana tıklamış. Öğlen panelde bütçe tükendi uyarısı gelince tıklayanların tamamının kendi statik IP’miz olduğunu fark ettik.",
                1, StoryMood::SKY->value, 'icon-bullhorn', 0, 0, PopularPeriod::MONTH->value, 760, 165, 6, 11,
                ['komisyon-faturasi'],
            ],
            [
                '#8488', 'itiraf-8488-barkod-karisikligi-depo', $catWarehouse, $roleCourier, 'LojistikKaptan',
                'Aynı raf koduna iki farklı varyant basınca yaşanan sessiz kaos',
                'Siyah kılıf yerine şeffaf kılıf giden 60 siparişe tek tek özür notu ve hediye kablo koruyucu gönderdik.',
                "Stajyer arkadaş barkod rulosunu ters takınca 60 adet siyah telefon kılıfı siparişine şeffaf kılıf etiketi basılmış. Müşteriler iade açmadan önce hepsini arayıp hediye göndererek krizi 4.9 puanla kapattık.",
                1, StoryMood::PLUM->value, 'icon-barcode', 0, 0, PopularPeriod::ALL->value, 640, 149, 5, 8,
                ['kargo-subesi'],
            ],
        ];

        $saved = [];
        foreach ($rows as [
            $serial, $slug, $catId, $roleId, $alias, $title, $excerpt, $body,
            $isStory, $mood, $avatarIcon, $isFeatured, $isPick, $period, $views, $upvotes, $comments, $shares, $tagSlugs,
        ]) {
            $confession = $this->confessions->save(new Confession([
                ConfessionColumn::SERIAL_CODE->value => $serial,
                ConfessionColumn::SLUG->value => $slug,
                ConfessionColumn::CATEGORY_ID->value => $catId,
                ConfessionColumn::AUTHOR_ROLE_ID->value => $roleId,
                ConfessionColumn::AUTHOR_ALIAS->value => $alias,
                ConfessionColumn::TITLE->value => $title,
                ConfessionColumn::EXCERPT->value => $excerpt,
                ConfessionColumn::BODY->value => $body,
                ConfessionColumn::IS_STORY->value => $isStory,
                ConfessionColumn::STORY_MOOD->value => $mood,
                ConfessionColumn::STORY_AVATAR_ICON->value => $avatarIcon,
                ConfessionColumn::IS_FEATURED->value => $isFeatured,
                ConfessionColumn::IS_EDITOR_PICK->value => $isPick,
                ConfessionColumn::POPULAR_PERIOD->value => $period,
                ConfessionColumn::VIEW_COUNT->value => $views,
                ConfessionColumn::UPVOTE_COUNT->value => $upvotes,
                ConfessionColumn::COMMENT_COUNT->value => $comments,
                ConfessionColumn::SHARE_COUNT->value => $shares,
                ConfessionColumn::STATUS->value => ConfessionStatus::PUBLISHED->value,
                ConfessionColumn::PUBLISHED_AT->value => '2026-10-24T12:00:00+00:00',
                ConfessionColumn::VERSION->value => 1,
            ]));

            $cid = $confession->id() ?? 0;
            foreach ($tagSlugs as $tSlug) {
                $tag = $tags[$tSlug] ?? null;
                if ($tag instanceof Tag && $tag->id() !== null) {
                    $this->confessionTags->attach($cid, $tag->id());
                }
            }
            $saved[] = $confession;
        }

        return $saved;
    }

    private function seedComments(?Confession $firstConfession): void
    {
        if ($firstConfession === null || $firstConfession->id() === null) {
            return;
        }
        $cid = $firstConfession->id();

        $parent = $this->comments->save(new Comment([
            ConfessionColumn::CONFESSION_ID->value => $cid,
            ConfessionColumn::PARENT_ID->value => null,
            ConfessionColumn::AUTHOR_ALIAS->value => 'ButikSahibi_16',
            ConfessionColumn::AUTHOR_BADGE->value => 'Pazaryeri Satıcısı',
            ConfessionColumn::IS_OP_REPLY->value => 0,
            ConfessionColumn::BODY->value => 'Abiye ve gece kıyafetlerinde güvenlik kilidi etiketi kullanmaya başladığımızdan beri bu tarz iadeler %70 azaldı, kesinlikle tavsiye ederim.',
            ConfessionColumn::UPVOTE_COUNT->value => 42,
            ConfessionColumn::STATUS->value => CommentStatus::PUBLISHED->value,
            ConfessionColumn::VERSION->value => 1,
        ]));

        $this->comments->save(new Comment([
            ConfessionColumn::CONFESSION_ID->value => $cid,
            ConfessionColumn::PARENT_ID->value => $parent->id(),
            ConfessionColumn::AUTHOR_ALIAS->value => 'TekstilSatıcısı_34',
            ConfessionColumn::AUTHOR_BADGE->value => 'Konu Sahibi',
            ConfessionColumn::IS_OP_REPLY->value => 1,
            ConfessionColumn::BODY->value => 'Harika fikir! Plastik mühürlü etiket siparişini bugün verdik, kargo paketleme masasına da ikinci kamerayı ekledik.',
            ConfessionColumn::UPVOTE_COUNT->value => 19,
            ConfessionColumn::STATUS->value => CommentStatus::PUBLISHED->value,
            ConfessionColumn::VERSION->value => 1,
        ]));

        $this->comments->save(new Comment([
            ConfessionColumn::CONFESSION_ID->value => $cid,
            ConfessionColumn::PARENT_ID->value => null,
            ConfessionColumn::AUTHOR_ALIAS->value => 'KargoOperasyon_01',
            ConfessionColumn::AUTHOR_BADGE->value => 'Lojistik Uzmanı',
            ConfessionColumn::IS_OP_REPLY->value => 0,
            ConfessionColumn::BODY->value => 'Paket açılış videolarında barkodun net okunması itiraz kurulunda en kritik kanıt oluyor.',
            ConfessionColumn::UPVOTE_COUNT->value => 15,
            ConfessionColumn::STATUS->value => CommentStatus::PUBLISHED->value,
            ConfessionColumn::VERSION->value => 1,
        ]));
    }

    private function entityId(array $map, string $slug): int
    {
        $entity = $map[$slug] ?? null;

        return ($entity instanceof BaseEntity && $entity->id() !== null) ? $entity->id() : 1;
    }
}
