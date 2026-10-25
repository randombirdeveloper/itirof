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
                'İtiraflar gerçekten tamamen anonim mi?',
                'Evet. Paylaşımlarınızda hesap veya kimlik bilgisi tutulmaz; yalnızca moderasyon ve güvenlik için tek yönlü kriptografik özet (hash) kullanılır.',
                'Are confessions truly completely anonymous?',
                'Yes. No account or personal identity is stored with your posts; only a one-way cryptographic hash is used for moderation and abuse prevention.',
            ],
            [
                FaqGroup::HOME->value, 2,
                'Marka veya kişi ismi vermek serbest mi?',
                'Hayır. Kişisel verileri, telefon numaralarını veya doğrudan hedef gösteren ticari unvanları içeren paylaşımlar yayınlanmadan önce maskelenir.',
                'Is it allowed to mention brand or person names?',
                'No. Submissions containing personal data, phone numbers, or directly targeted trade titles are redacted prior to publication.',
            ],
            [
                FaqGroup::HOME->value, 3,
                'Gönderdiğim itiraf ne zaman yayınlanır?',
                'Editöryel moderasyon ekibimiz içerikleri KVKK ve topluluk ilkelerine göre inceledikten sonra ortalama 15–45 dakika içinde yayına alır.',
                'When will my submitted confession be published?',
                'Our editorial moderation team reviews submissions against privacy and community guidelines and publishes them within 15–45 minutes on average.',
            ],
            [
                FaqGroup::APPEAL->value, 1,
                'İçerik kaldırma başvurusu ne kadar sürede sonuçlanır?',
                'Geçerli referans numarası ile iletilen başvurular ön incelemeye alınır ve en geç 24 saat içinde sonuçlandırılarak e-posta ile bildirilir.',
                'How long does a content removal appeal take?',
                'Appeals submitted with a valid reference code enter preliminary review and are resolved within 24 hours with email notification.',
            ],
            [
                FaqGroup::APPEAL->value, 2,
                'Kendi paylaştığım itirafı sonradan sildirebilir miyim?',
                'Evet. İtiraf numaranızı (#8492 gibi) ve paylaşım zamanını belirterek başvuru formundan anında kaldırma talep edebilirsiniz.',
                'Can I request removal of a confession I posted myself?',
                'Yes. You can request immediate removal via the appeal form by providing the confession serial code (such as #8492) and approximate time.',
            ],
            [
                FaqGroup::KVKK->value, 1,
                'IP adresim veya tarayıcı bilgilerim saklanıyor mu?',
                'Ham IP adresleri veritabanında saklanmaz; yalnızca mükerrer oy ve spam önleme amacıyla tuzlanmış SHA-256 özeti geçici olarak işlenir.',
                'Are my IP address or browser details stored?',
                'Raw IP addresses are not stored in the database; only a salted SHA-256 digest is processed temporarily to prevent duplicate votes and spam.',
            ],
            [
                FaqGroup::KVKK->value, 2,
                'KVKK kapsamındaki resmi veri sahibi haklarımı nasıl kullanabilirim?',
                'İtiraz ve Kaldırma sayfasındaki resmi başvuru formu üzerinden 6698 sayılı KVKK Madde 11 kapsamındaki tüm taleplerinizi iletebilirsiniz.',
                'How can I exercise my official data subject rights under KVKK/GDPR?',
                'You can submit all requests under KVKK Article 11 via the official form on the Appeal & Removal page.',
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
