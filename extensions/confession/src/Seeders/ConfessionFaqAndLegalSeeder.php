<?php

declare(strict_types=1);

namespace Extensions\Confession\Seeders;

use Extensions\Confession\Entities\Faq;
use Extensions\Confession\Entities\FaqTranslation;
use Extensions\Confession\Entities\KvkkMatrixRow;
use Extensions\Confession\Entities\KvkkMatrixTranslation;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\FaqGroup;
use Extensions\Confession\Repositories\FaqRepository;
use Extensions\Confession\Repositories\FaqTranslationRepository;
use Extensions\Confession\Repositories\KvkkMatrixRepository;
use Extensions\Confession\Repositories\KvkkMatrixTranslationRepository;

final class ConfessionFaqAndLegalSeeder
{
    public function __construct(
        private readonly FaqRepository $faqs = new FaqRepository(),
        private readonly FaqTranslationRepository $faqTranslations = new FaqTranslationRepository(),
        private readonly KvkkMatrixRepository $kvkkRows = new KvkkMatrixRepository(),
        private readonly KvkkMatrixTranslationRepository $kvkkTranslations = new KvkkMatrixTranslationRepository(),
    ) {}

    public function seed(): void
    {
        if ($this->faqs->count() > 0) {
            return;
        }

        $this->seedFaqs();
        $this->seedKvkkMatrix();
    }

    private function seedFaqs(): void
    {
        $items = [
            [
                FaqGroup::HOME->value, 1,
                'Paylaşımlar gerçekten tamamen anonim mi?',
                'Evet. İtiraf veya yorum gönderirken üyelik, ad-soyad veya öğrenci numarası talep edilmez. Tema ve renk tercihlerin yalnızca kendi cihazının LocalStorage alanında tutulur. Detaylı veri işleme ilkeleri için KVKK Aydınlatma Metni sayfasını inceleyebilirsin.',
                'Are posts truly completely anonymous?',
                'Yes. No membership, full name, or student ID is requested when submitting a confession or comment. Your theme and accent preferences are stored only in your device LocalStorage.',
            ],
            [
                FaqGroup::HOME->value, 2,
                'Hangi itiraflar moderasyonda reddedilir?',
                'Hasta mahremiyetini ihlal eden vaka detayları, açık isim-soyisim veya telefon numarası içeren paylaşımlar, hedef gösterici hakaret ve sınav güvenliğini bozan içerikler kesinlikle yayına alınmaz.',
                'Which confessions are rejected in moderation?',
                'Case details violating patient privacy, posts containing full names or phone numbers, targeted harassment, and content compromising exam integrity are strictly rejected.',
            ],
            [
                FaqGroup::HOME->value, 3,
                'Yayındaki bir itirafa nasıl itiraz edebilirim veya kaldırtabilirim?',
                'Her itiraf kartının altındaki “Bildir” bağlantısına tıklayarak veya doğrudan İtiraz & Uyar-Kaldır Başvurusu sayfasından itiraf numarasını (#2418 gibi) ileterek 24 saat içinde inceleme başlatabilirsin.',
                'How can I appeal or request removal of a published confession?',
                'Click the “Report” link below any confession card or submit the confession serial number (such as #2418) via the Appeal & Takedown page to initiate a review within 24 hours.',
            ],
            [
                FaqGroup::APPEAL->value, 1,
                'Hangi içerikler ön moderasyonda doğrudan reddedilir?',
                'Açık ad-soyad, telefon numarası, sosyal medya kullanıcı adı, öğrenci numarası veya hastanın kimliğini ifşa edebilecek klinik/nöbet paylaşımları doğrudan reddedilir.',
                'Which contents are directly rejected in pre-moderation?',
                'Posts containing full names, phone numbers, social media handles, student IDs, or clinical/shift details that could identify a patient are directly rejected.',
            ],
            [
                FaqGroup::APPEAL->value, 2,
                'Kendi yazdığım anonim bir itirafı sonradan sildirebilir miyim?',
                'Evet. İtiraf numaranızı (#2418 gibi) ve paylaşımın yaklaşık gönderim saatini belirterek başvuru formundan anında kaldırma talep edebilirsiniz.',
                'Can I request removal of an anonymous confession I wrote myself?',
                'Yes. You can request immediate removal via the appeal form by providing the confession serial code (such as #2418) and approximate time.',
            ],
            [
                FaqGroup::KVKK->value, 1,
                'IP adresim veya tarayıcı bilgilerim saklanıyor mu?',
                'Ham IP adresleri açık metin olarak saklanmaz; yalnızca mükerrer oy ve spam önleme amacıyla tuzlanmış SHA-256 özeti geçici olarak işlenir.',
                'Are my IP address or browser details stored?',
                'Raw IP addresses are not stored in plain text; only a salted SHA-256 digest is processed temporarily to prevent duplicate votes and spam.',
            ],
            [
                FaqGroup::KVKK->value, 2,
                'KVKK 11. Madde kapsamındaki haklarımı nasıl kullanabilirim?',
                'İtiraz ve Kaldırma sayfasındaki resmi başvuru formu üzerinden 6698 sayılı KVKK Madde 11 kapsamındaki tüm taleplerinizi iletebilirsiniz.',
                'How can I exercise my official data subject rights under KVKK Art. 11?',
                'You can submit all requests under KVKK Article 11 via the official form on the Appeal & Takedown page.',
            ],
        ];

        foreach ($items as [$group, $pos, $qTr, $aTr, $qEn, $aEn]) {
            $faq = $this->faqs->save(new Faq([
                ConfessionColumn::GROUP_KEY->value => $group,
                ConfessionColumn::POSITION->value => $pos,
                ConfessionColumn::IS_ACTIVE->value => 1,
            ]));

            $fid = $faq->id() ?? 0;
            $this->faqTranslations->save(new FaqTranslation([
                ConfessionColumn::FAQ_ID->value => $fid,
                ConfessionColumn::LOCALE->value => 'tr',
                ConfessionColumn::QUESTION->value => $qTr,
                ConfessionColumn::ANSWER->value => $aTr,
            ]));
            $this->faqTranslations->save(new FaqTranslation([
                ConfessionColumn::FAQ_ID->value => $fid,
                ConfessionColumn::LOCALE->value => 'en',
                ConfessionColumn::QUESTION->value => $qEn,
                ConfessionColumn::ANSWER->value => $aEn,
            ]));
        }
    }

    private function seedKvkkMatrix(): void
    {
        $rows = [
            [
                1,
                'Anonim İçerik Verisi (İtiraf & Yorum Metni)',
                'Topluluk deneyimi paylaşımı ve editöryel yayın',
                'KVKK m.5/2-f (Meşru Menfaat) ve Açık Beyan',
                'Yayında kaldığı sürece / Kaldırma talebine kadar',
                'Anonymous Content Data (Confession & Comment Text)',
                'Community experience sharing and editorial publishing',
                'KVKK Art. 5/2-f (Legitimate Interest) & Explicit Consent',
                'Duration of publication / Until removal request',
            ],
            [
                2,
                'Güvenlik Özeti (Tuzlanmış SHA-256 Actor Hash)',
                'Spam koruması, hız sınırlandırma ve mükerrer oy engelleme',
                'KVKK m.5/2-ç (Hukuki Yükümlülük) ve 5651 sayılı Kanun',
                '30 Gün (Otomatik anonimleştirme / silme)',
                'Security Digest (Salted SHA-256 Actor Hash)',
                'Spam prevention, rate limiting, and duplicate vote guard',
                'KVKK Art. 5/2-c (Legal Obligation) & Law No. 5651',
                '30 Days (Automatic anonymization / purge)',
            ],
            [
                3,
                'İtiraz & Kaldırma Başvuru Verisi (E-posta & Talep Detayı)',
                'Hak ihlali iddialarının incelenmesi ve geri bildirim',
                'KVKK m.5/2-e (Bir hakkın tesisi, kullanılması veya korunması)',
                'Başvuru sonuçlandıktan sonra 1 Yıl',
                'Appeal & Removal Request Data (Email & Request Details)',
                'Investigation of rights infringement claims and response',
                'KVKK Art. 5/2-e (Establishment, exercise, or protection of a right)',
                '1 Year after resolution of the appeal',
            ],
        ];

        foreach ($rows as [$pos, $catTr, $purpTr, $legTr, $retTr, $catEn, $purpEn, $legEn, $retEn]) {
            $row = $this->kvkkRows->save(new KvkkMatrixRow([
                ConfessionColumn::POSITION->value => $pos,
                ConfessionColumn::IS_ACTIVE->value => 1,
            ]));

            $rid = $row->id() ?? 0;
            $this->kvkkTranslations->save(new KvkkMatrixTranslation([
                ConfessionColumn::ROW_ID->value => $rid,
                ConfessionColumn::LOCALE->value => 'tr',
                ConfessionColumn::DATA_CATEGORY->value => $catTr,
                ConfessionColumn::PURPOSE->value => $purpTr,
                ConfessionColumn::LEGAL_BASIS->value => $legTr,
                ConfessionColumn::RETENTION_PERIOD->value => $retTr,
            ]));
            $this->kvkkTranslations->save(new KvkkMatrixTranslation([
                ConfessionColumn::ROW_ID->value => $rid,
                ConfessionColumn::LOCALE->value => 'en',
                ConfessionColumn::DATA_CATEGORY->value => $catEn,
                ConfessionColumn::PURPOSE->value => $purpEn,
                ConfessionColumn::LEGAL_BASIS->value => $legEn,
                ConfessionColumn::RETENTION_PERIOD->value => $retEn,
            ]));
        }
    }
}
