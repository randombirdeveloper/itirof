# 🎓 Kampüs İtiraf & Topluluk Platformu

[![PHP Version](https://img.shields.io/badge/PHP-8.4%2B%20%7C%208.5-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Version](https://img.shields.io/badge/Sürüm-v1.11.0-blue.svg)](CHANGELOG.md)
[![Architecture](https://img.shields.io/badge/Architecture-Modular%20Extensions%20%2F%20Hexagonal-blue)](docs/ARCHITECTURE.md)
[![Quality Gate](https://img.shields.io/badge/PHPStan-Level%20Max%20(0%20errors)-brightgreen)](phpstan.neon)
[![Test Suite](https://img.shields.io/badge/Tests-146%20Passed%20(609k%2B%20assertions)-success)](tests/)
[![Docker Ready](https://img.shields.io/badge/Docker-Ready-2496ED?logo=docker&logoColor=white)](docker-compose.yml)
[![License](https://img.shields.io/badge/Lisans-MIT-yellow.svg)](LICENSE)
[![i18n](https://img.shields.io/badge/i18n-TR%20%7C%20EN-orange)](resources/lang/)
[![Franchise](https://img.shields.io/badge/Ağ-Çoklu%20Kampüs%20(Franchise)-purple.svg)](docs/MULTISITE.md)

Üniversiteler, kampüsler ve yerel topluluklar için geliştirilmiş; üyelerin özgürce ve güvenle paylaşımlarda bulunabildiği, anketler ve eğlenceli etkinliklerle kampüsün nabzını tutan **yeni nesil anonim topluluk ve itiraf platformu**.

---

## 🌟 Genel Bakış

**Kampüs İtiraf**, öğrencilerin ve topluluk üyelerinin kimlik kaygısı taşımadan anılarını, düşüncelerini ve içlerini dökmek istedikleri hikayeleri paylaşabilecekleri modern bir dijital buluşma noktasıdır.

Geleneksel itiraf sayfalarının ötesine geçen platform; **akıllı yapay zeka moderasyonu**, **etkileşimli hikaye sahnesi**, **kampüs anketleri**, **ship (eşleştirme) panosu** ve **çoklu kampüs ağı** gibi modüllerle zenginleştirilmiş kapsamlı bir sosyal ekosistem sunar:
- **Sıfır Domain Bağımlılıklı Çekirdek (Pure Core Isolation)**: Çekirdek (`app/`), iş alanı varlıklarından tamamen bağımsızdır; tüm işlevler modüler eklentiler (`extensions/`) ve şablonlar (`themes/`) üzerinden dinamik olarak bağlanır.
- **Güvenli ve Seviyeli Anonimlik**: Kullanıcıların kişisel verilerini açığa çıkarmadan özgürce ifade ortamı sağlarken, çoklu AI motorları (Gemini, Claude, OpenAI, DeepSeek, Groq) ve otomatik küfür maskeleme ile siber zorbalığı engeller.
- **Yüksek Performans & Esneklik**: Redis önbellekleme, PSR-15 katmanlı middleware yaşam döngüsü, sürükle-bırak sayfa düzenleyici (PageBuilder) ve tek kurulumla yüzlerce üniversiteyi yönetebilen franchise altyapısı.

---

## 📸 Görsel Vitrin

### Topluluk İtiraf Akışı & Hikaye Sahnesi (Story Stage)
![Ana Sayfa ve Topluluk Akışı Önizlemesi](docs/screenshots/home-preview.png)

### Yönetim ve Kontrol Merkezi
![Yönetim Paneli ve Sistem Genel Bakışı Önizlemesi](docs/screenshots/admin-preview.png)

---

## 🏛️ Sistem Mimarisi ve Modüler Eklentiler

Platform, domain bağımsız bir çekirdek altyapı üzerine kurulu bağımsız ve pluggable eklentilerden meydana gelir:

| Eklenti (Extension) | Mimari Sorumluluk ve Yetenekler |
| :--- | :--- |
| **`extensions/confession`** | Anonim veya kayıtlı itiraf gönderimi, kategori filtreleri, duygu reaksiyonları ve seviyeli yorum zincirleri. |
| **`extensions/aimoderation`** | Çoklu sağlayıcı destekli (Gemini, Claude, OpenAI, DeepSeek, Groq) otomatik spam, nefret söylemi ve toksisite filtresi. |
| **`extensions/wordfilter`** | Kelime tabanlı küfür/hakaret yakalama, yıldızlama/maskeleme ve şüpheli içerikleri otomatik karantinaya alma. |
| **`extensions/poll`** | Kampüsün gündemini belirleyen haftalık/konu bazlı anketler ve itiraf içi entegre oylama mekanizması. |
| **`extensions/ship`** | Topluluğun birbirine yakıştırdığı ikilileri eşleştirme panosu ve gerçek zamanlı uyum yüzdesi oylaması. |
| **`extensions/pagebuilder`** | Kod yazmadan ana sayfa ve alt sayfa slotlarına bileşenleri sürükle-bırak yöntemiyle yerleştirme motoru. |
| **`extensions/franchise`** | Tek bir veritabanı/kod tabanıyla farklı üniversiteler için bağımsız alt alan adları (`*.localhost`) ve izole yönetim. |
| **`extensions/auth`** | Üyelik portalı, şifreli kimlik doğrulama, oturum güvenliği ve yönetici girişini etkilemeyen üyelik açma/kapama kapısı. |
| **`extensions/announcement`** | Kampüs duyuruları, etkinlik takvimi, acil durum bildirimleri ve yönetici yayınları. |
| **`extensions/report`** | Kullanıcı şikayet akışı, moderasyon inceleme kuyruğu ve şeffaf KVKK/içerik kaldırma itiraz sorgulama sistemi. |

---

## ✨ Öne Çıkan Özellikler

### 🗣️ Anonim İtiraf ve Paylaşım Akışı
- **Özgürce Paylaşım**: Kullanıcılar ister tamamen anonim olarak, ister isteğe bağlı üye hesaplarıyla itiraf gönderebilir.
- **Kategoriler ve Etiketler**: Aşk, dersler, yurt yaşamı, kampüs dedikoduları ve sınavlar gibi tematik kategorilerle düzenli içerik akışı.
- **Duygu Reaksiyonları ve Yorumlar**: Beğenme, şaşırma, kalp gibi anlık tepkiler verme ve itiraflar altında seviyeli sohbet başlatma.
- **Öne Çıkanlar ve Trendler**: Topluluğun en çok ilgi gösterdiği paylaşımların vitrine çıkarılması.

### ⚡ Hikaye Sahnesi (Story Stage)
- Popüler sosyal medya uygulamalarındaki gibi sayfanın üstünde yer alan dinamik hikaye akışı.
- Kampüsün en güncel ve en çok konuşulan itiraflarını hızlıca kaydırarak görsel bir şeritte okuma imkânı.

### 📊 Kampüs Anketleri
- Kampüsün gündemini belirleyen haftalık veya konu bazlı anketler.
- İtirafların içine entegre edilebilen soru-cevaplar ve doğrudan kenar çubuğundan tek tıkla oy kullanma.

### 💘 Kampüs Eşleştirme (Ship Panosu)
- Kampüste birbirine yakıştırılan kişileri veya eğlenceli ikilileri eşleştirme alanı.
- Topluluğun oylarıyla belirlenen canlı uyum yüzdesi ve sempatik yorumlaşma ortamı.

### 🤖 Akıllı Moderasyon ve Güvenlik
- **Yapay Zeka Destekli Filtreleme**: Gönderileri otomatik inceleyen çoklu AI desteği (Gemini, Claude, OpenAI, DeepSeek, Groq).
- **Yasaklı Kelime & Küfür Koruması**: Hakaret ve nefret söylemini anında yakalayan, maskeleyen veya karantinaya alan otomatik filtre.
- **Topluluk Şikayet Mekanizması**: Rahatsız edici içeriklerin kullanıcılar tarafından tek tıkla moderasyon kuyruğuna bildirilmesi.
- **KVKK ve İtiraz Süreci**: İçerik kaldırma ve hak ihlali başvurularının şeffaf bir şekilde takip edilebildiği itiraz sorgulama sistemi.

### 🎨 4-Tab Kişiselleştirilebilir Görünüm Sihirbazı
- **4 Yüzey Teması**: Açık (Light), Koyu (Dark), Gece Yarısı (Midnight) ve Okyanus (Ocean).
- **5 Vurgu Rengi**: Crimson (Kırmızı), Mavi, Zümrüt Yeşili, Camgöbeği ve Kehribar.
- **Tipografi Seçenekleri**: Modern dinamik yazı tipi (`Outfit`) veya samimi el yazısı hissi veren (`Caveat`).
- **Esnek Yerleşim**: Üst bar veya sol menü navigasyonu; tekli, ikili veya üçlü sütun akışı.

### 🏛️ Çoklu Kampüs ve Topluluk Ağı (Franchise)
- Tek bir merkezi sistemden birden çok üniversite, fakülte veya kulüp için özel alt alan adı (`*.localhost` veya özel alan adları) oluşturma.
- Her kampüsün kendi akışını, itiraflarını ve moderatörlerini bağımsız olarak yönetebilmesi.

### 🛠️ Görsel Sayfa Düzenleyici (PageBuilder) & Yönetim
- Kod yazmadan ana sayfa ve alt sayfaların bloklarını, bileşenlerini sürükle-bırak yöntemiyle düzenleme.
- Kapsamlı yönetici paneli üzerinden kullanıcı yetkilendirmesi, duyuru yönetimi ve detaylı içerik denetimi.

### 🌍 Çift Dil Desteği (TR / EN)
- Türkçe ve İngilizce dil desteği ile hem yerel hem de uluslararası öğrencilere hitap eden %100 çeviri paritesi.

---

## 📋 Teknoloji Yığını ve Gereksinimler

- **Dil ve Çalışma Zamanı**: PHP 8.4+ / PHP 8.5 (CLI & PHP-FPM)
- **Veritabanı**: MariaDB 11.4+ (MySQL uyumlu ilişkisel veritabanı)
- **Önbellek ve Oturum**: Redis 7.4+ (Önbellek, oturum yönetimi ve hız sınırlama)
- **Web Sunucusu**: Nginx 1.27+ (Reverse Proxy & HTTP/2)
- **Şablon Motoru**: Twig 3.14+ / 3.30+ (Sıfır inline style/script politikası)
- **Test ve Kalite Standartları**: PHPUnit 12.5 (146 test, 609k+ assertion), PHPStan Level Max (Level 8)

---

## 🚀 Hızlı Başlangıç

### 1. Depoyu Klonlayın ve Ortam Dosyasını Hazırlayın

```bash
git clone https://github.com/randombirdeveloper/itiraf.git
cd itiraf
cp .env.example .env
```

### 2. Docker Konteynerlerini Başlatın

```bash
docker compose up -d --build
```

### 3. Uygulamayı Açın

Konteynerler hazır olduğunda tarayıcınızdan aşağıdaki uç noktalara erişebilirsiniz:

| Sayfa | Türkçe Bağlantı | İngilizce Bağlantı | Açıklama |
| :--- | :--- | :--- | :--- |
| **Ana Sayfa / Akış** | [http://localhost:8081/tr/itiraflar](http://localhost:8081/tr/itiraflar) | [http://localhost:8081/en/confessions](http://localhost:8081/en/confessions) | Kampüs ana sayfası, hikaye sahnesi ve itiraf akışı |
| **İtiraf Gönder** | [http://localhost:8081/tr/itiraf-yaz](http://localhost:8081/tr/itiraf-yaz) | [http://localhost:8081/en/submit-confession](http://localhost:8081/en/submit-confession) | Yeni itiraf oluşturma ve kategori seçimi |
| **Kampüs Ship Panosu** | [http://localhost:8081/tr/ship](http://localhost:8081/tr/ship) | [http://localhost:8081/en/ship](http://localhost:8081/en/ship) | Topluluk ikilileri ve uyum oylama alanı |
| **İtiraz & KVKK** | [http://localhost:8081/tr/itiraz-basvurusu](http://localhost:8081/tr/itiraz-basvurusu) | [http://localhost:8081/en/content-appeal](http://localhost:8081/en/content-appeal) | İçerik kaldırma ve itiraz başvuru takibi |
| **Yönetici Girişi** | [http://localhost:8081/tr/yonetim/oturum-ac](http://localhost:8081/tr/yonetim/oturum-ac) | [http://localhost:8081/en/admin/sign-in](http://localhost:8081/en/admin/sign-in) | Yönetici güvenli giriş kapısı |
| **Yönetim Paneli** | [http://localhost:8081/tr/yonetim](http://localhost:8081/tr/yonetim) | [http://localhost:8081/en/admin](http://localhost:8081/en/admin) | Yönetici genel bakış, metrikler ve ayarlar |

> **🔐 Varsayılan Yönetici Bilgileri:**
> - **Kullanıcı**: `admin` (veya `admin@example.com`)
> - **Şifre**: `admin`

---

## 🛠️ Geliştirici Araçları ve Otomasyon

Projede kod kalitesini, statik analizi ve testleri yönetmek için yerleşik betikler bulunmaktadır:

```bash
composer run test          # PHPUnit test paketini çalıştırır (146 test, 609k+ assertion)
composer run analyse       # PHPStan statik kod analizini çalıştırır (Level Max)
composer run style         # PHP-CS-Fixer kod stili uyumluluğunu kontrol eder
composer run style:fix     # Kod stili ihlallerini otomatik düzeltir
```

---

## 📁 Dizin Yapısı

```text
├── app/
│   ├── Kernel/            # Konteyner, servis sağlayıcıları ve çekirdek bootstrap
│   ├── Http/              # PSR-7 / PSR-15 router, middleware pipeline ve responders
│   ├── Controllers/       # Çekirdek ve yönetim paneli HTTP denetleyicileri
│   ├── Database/          # Fluent ORM, QueryBuilder ve SchemaBuilder
│   ├── Entities/          # Domain entity tanımları ve veri modelleri
│   ├── Services/          # Kimlik doğrulama, tema tercihleri ve altyapı servisleri
│   ├── Security/          # RBAC yetkilendirme motoru, CSP ve güvenlik politikaları
│   ├── View/              # Twig motor adaptörü ve ui_* bileşen kütüphanesi
│   ├── I18n/              # Çift dilli (TR/EN) çeviri çözümleyici
│   └── Assets/            # Varlık yükleyici ve kapsam yöneticisi
├── config/                # Modüler ortam ve çekirdek yapılandırma dosyaları
├── database/              # Veritabanı şemaları, seeder ve migrasyon dosyaları
├── docs/                  # Mimari, güvenlik, Docker ve modüler bellek fihristi
├── extensions/            # 11 adet bağımsız iş alanı eklentisi (confession, aimoderation vb.)
├── public/                # Belge kökü (index.php, derlenmiş varlıklar, statik dosyalar)
├── resources/             # Dil sözlükleri (resources/lang/{en,tr}) ve görünüm bileşenleri
├── storage/               # Önbellek, log ve yüklenen medya dosyaları
├── tests/                 # Kapsamlı PHPUnit birim ve entegrasyon test paketi
└── themes/
    ├── default/           # 4-Tab görünüm sihirbazlı modern kullanıcı teması
    ├── admin-default/     # Standart yönetim paneli teması
    └── admin-ocean/       # Okyanus temalı yönetim arayüzü
```

---

## 📚 Teknik Dokümantasyon İndeksi

Mimari yapı, güvenlik standartları, veritabanı şeması ve eklenti geliştirme kılavuzları için hazırlanan özel belgeler:

| Belge | Kapsam ve İçerik |
| :--- | :--- |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Katmanlı MVC mimarisi, saf çekirdek izolasyonu ve istek yaşam döngüsü |
| [`docs/SECURITY.md`](docs/SECURITY.md) | Güvenlik protokolleri, CSP, RBAC, oturum yönetimi ve moderasyon denetimi |
| [`docs/EXTENSIONS.md`](docs/EXTENSIONS.md) | Modüler eklenti, tema ve kanca (hook) geliştirme kılavuzu |
| [`docs/PAGEBUILDER.md`](docs/PAGEBUILDER.md) | Sürükle-bırak sayfa slotları ve bileşen kütüphanesi mimarisi |
| [`docs/MULTISITE.md`](docs/MULTISITE.md) | Çoklu kampüs (franchise) altyapısı ve çok kiracılı (multi-tenant) izolasyon prensipleri |
| [`docs/DOCKER.md`](docs/DOCKER.md) | Konteyner orkestrasyonu, performans optimizasyonu ve dağıtım |
| [`CHANGELOG.md`](CHANGELOG.md) | Detaylı sürüm notları ve değişiklik geçmişi |

---

## 🔒 Güvenlik Bildirimi

Bir güvenlik açığı tespit etmeniz durumunda lütfen sorumlu açıklama (responsible disclosure) ilkelerine uygun olarak proje yöneticileriyle iletişime geçiniz. Bildirilen tüm zafiyetler öncelikli olarak değerlendirilir ve güvenlik güncellemeleri ivedilikle yayınlanır.

---

## 📄 Lisans

Bu proje [MIT Lisansı](LICENSE) kapsamında açık kaynak olarak lisanslanmıştır.
