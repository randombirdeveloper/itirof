<?php

declare(strict_types=1);

namespace Extensions\Confession\Seeders;

use App\Entities\BaseEntity;
use Extensions\Confession\Entities\Comment;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Entities\Tag;
use Extensions\Confession\Enums\CommentStatus;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionIcon;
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

    public function syncExistingIcons(): void
    {
        $storyIcons = [
            'itiraf-2418-dahiliye-vizitinde-nadir-sendrom' => ConfessionIcon::STETHOSCOPE->value,
            'itiraf-2397-yagmurda-semsiyesini-paylasan-meslektas' => ConfessionIcon::HEART->value,
            'itiraf-2415-amfi-1-bordo-stetoskop-ve-anatomi-notlari' => ConfessionIcon::KEY->value,
            'itiraf-2411-kutuphane-ikinci-kat-anatomi-atlasi' => ConfessionIcon::BOOK_OPEN->value,
            'itiraf-2404-biyokimya-dersinde-filtre-kahve-cevabi' => ConfessionIcon::MUG_HOT->value,
        ];
        foreach ($storyIcons as $slug => $icon) {
            $confession = $this->confessions->findBySlug($slug);
            if ($confession !== null && $confession->storyAvatarIcon() !== $icon) {
                $this->confessions->save($confession->set(ConfessionColumn::STORY_AVATAR_ICON, $icon));
            }
        }
    }

    private function seedConfessions(array $categories, array $roles, array $tags): array
    {
        $catLove = $this->entityId($categories, 'ask-iliskiler');
        $catLost = $this->entityId($categories, 'kayip-esya');
        $catClinic = $this->entityId($categories, 'tip-hastane');
        $catLibrary = $this->entityId($categories, 'kutuphane-ders');
        $catCampus = $this->entityId($categories, 'kampus-yurt');

        $roleY3 = $this->entityId($roles, 'donem-3-tip');
        $roleY4 = $this->entityId($roles, 'donem-4-stajyer');
        $roleIntern = $this->entityId($roles, 'intorn');
        $roleY2 = $this->entityId($roles, 'donem-2');
        $roleY1 = $this->entityId($roles, 'donem-1');

        $rows = [
            [
                '#2418', 'itiraf-2418-dahiliye-vizitinde-nadir-sendrom', $catClinic, $roleY4, 'dönem 4 stajyer',
                'Dahiliye stajında hocanın sorduğu nadir sendromu diziden hatırlayıp cevapladım',
                'dönem 4: Hangi dizi olduğunu söyle de yarınki vizitten önce biz de izleyelim.',
                'Dahiliye stajında hocanın sorduğu nadir sendromu tamamen bir gece önce izlediğim diziden hatırlayıp doğru cevapladım. Hoca bütün gruba beni örnek gösterdi, şimdi herkes notlarımı istiyor ama ortada not yok.',
                1, StoryMood::WARM->value, ConfessionIcon::STETHOSCOPE->value, 1, 1, PopularPeriod::TODAY->value, 1420, 184, 3, 23,
                ['poliklinik', 'gecenobeti'],
            ],
            [
                '#2397', 'itiraf-2397-yagmurda-semsiyesini-paylasan-meslektas', $catLove, $roleIntern, 'intörn',
                'Sabah yağmurunda metro çıkışında şemsiyesini paylaşan mavi yağmurluklu meslektaşım',
                'intörn: Mavi yağmurluklu olan bendim, yarın sabah yine aynı saatte metro çıkışındayım kahve ısmarlama sırası sende.',
                'Sabah yağmurunda kampüs metro çıkışında şemsiyesini paylaşıp hastane girişine kadar eşlik eden mavi yağmurluklu meslektaşım, acil servise kuru yetişmemi sağladın ama heyecandan adını bile soramadım.',
                1, StoryMood::LAVENDER->value, ConfessionIcon::HEART->value, 0, 1, PopularPeriod::TODAY->value, 1180, 198, 19, 14,
                ['kampusmetro', 'gecenobeti'],
            ],
            [
                '#2415', 'itiraf-2415-amfi-1-bordo-stetoskop-ve-anatomi-notlari', $catLost, $roleY3, 'dönem 3 • tıp',
                'Amfi 1’de öğle arası bordo renkli stetoskopumu ve anatomi kurul özetlerimi unuttum',
                'dönem 3: Ön sıradaki bordo stetoskopu görevli abiye teslim ettik, danışmadan alabilirsin!',
                'Amfi 1’de öğle arası bordo renkli stetoskopumu ve içinde anatomi kurul özetlerimin olduğu şeffaf dosyayı unuttum. Bulan kişi dekanlık danışmaya veya kantin kasasına bırakabilirse dünyalar benim olur.',
                1, StoryMood::SAGE->value, ConfessionIcon::KEY->value, 0, 0, PopularPeriod::WEEK->value, 890, 116, 14, 9,
                ['kayipesya', 'amfi1'],
            ],
            [
                '#2411', 'itiraf-2411-kutuphane-ikinci-kat-anatomi-atlasi', $catLibrary, $roleY2, 'dönem 2',
                'Kütüphanenin 2. katında her akşam aynı saatte anatomi atlasıyla boğuşan arkadaş',
                'dönem 2: O masadaki bendim, brakiyal pleksusu çizerken ruhumu teslim ediyordum teşekkürler.',
                'Kütüphanenin 2. katında her akşam aynı saatte anatomi atlasıyla boğuşan arkadaş, yan masadan senin o çizimlerle mücadeleni izlemek bizim masanın tek motivasyonu oldu. Pes etme, bu komite geçilecek.',
                1, StoryMood::SKY->value, ConfessionIcon::BOOK_OPEN->value, 0, 0, PopularPeriod::MONTH->value, 940, 142, 17, 11,
                ['merkezkutuphane'],
            ],
            [
                '#2404', 'itiraf-2404-biyokimya-dersinde-filtre-kahve-cevabi', $catCampus, $roleY1, 'dönem 1',
                'Biyokimya dersinde hız kısıtlayıcı basamağa uykulu halde filtre kahve hocam dedim',
                'dönem 1: O derste ön sıradaydım, hoca bile gülmemek için kürsüye eğildi efsane anlardı.',
                'Biyokimya dersinde arka sırada uyuyakalıp hoca bu reaksiyonun hız kısıtlayıcı basamağı nedir diye sorduğunda uykulu halde filtre kahve hocam dedim. Amfideki kahkaha sesini unutamıyorum.',
                1, StoryMood::PLUM->value, ConfessionIcon::MUG_HOT->value, 0, 0, PopularPeriod::ALL->value, 1650, 269, 41, 28,
                ['amfi2', 'yemekhane'],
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
            ConfessionColumn::AUTHOR_ALIAS->value => 'dönem 4',
            ConfessionColumn::AUTHOR_BADGE->value => 'Aynı Staj Grubu',
            ConfessionColumn::IS_OP_REPLY->value => 0,
            ConfessionColumn::BODY->value => 'Hangi dizi olduğunu söyle de yarınki vizitten önce biz de izleyelim. Hoca sabah vizitinde senin cevabından sonra bütün gruba ekstra vaka sorusu sordu!',
            ConfessionColumn::UPVOTE_COUNT->value => 64,
            ConfessionColumn::STATUS->value => CommentStatus::PUBLISHED->value,
            ConfessionColumn::VERSION->value => 1,
        ]));

        $this->comments->save(new Comment([
            ConfessionColumn::CONFESSION_ID->value => $cid,
            ConfessionColumn::PARENT_ID->value => $parent->id(),
            ConfessionColumn::AUTHOR_ALIAS->value => 'dönem 4 stajyer',
            ConfessionColumn::AUTHOR_BADGE->value => 'İtiraf Sahibi',
            ConfessionColumn::IS_OP_REPLY->value => 1,
            ConfessionColumn::BODY->value => 'Lupus değildi söz veriyorum, 3. sezon 11. bölümdü; yarın sabah kantinde çay ısmarlarsan özetini anlatırım.',
            ConfessionColumn::UPVOTE_COUNT->value => 39,
            ConfessionColumn::STATUS->value => CommentStatus::PUBLISHED->value,
            ConfessionColumn::VERSION->value => 1,
        ]));

        $this->comments->save(new Comment([
            ConfessionColumn::CONFESSION_ID->value => $cid,
            ConfessionColumn::PARENT_ID->value => null,
            ConfessionColumn::AUTHOR_ALIAS->value => 'dönem 3 • tıp',
            ConfessionColumn::AUTHOR_BADGE->value => 'Kampüs Üyesi',
            ConfessionColumn::IS_OP_REPLY->value => 0,
            ConfessionColumn::BODY->value => 'Seneye dahiliye stajına geçmeden izlenecekler listesini acil paylaşman lazım, komite notlarından daha verimli duruyor.',
            ConfessionColumn::UPVOTE_COUNT->value => 21,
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
