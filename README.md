# 🎓 Kampüs İtiraf & Topluluk Platformu

[![Sürüm](https://img.shields.io/badge/sürüm-v1.11.0-blue.svg)](CHANGELOG.md)
[![Lisans](https://img.shields.io/badge/lisans-MIT-green.svg)](LICENSE)
[![Dil](https://img.shields.io/badge/dil-Türkçe%20%7C%20English-orange.svg)](#çift-dil-desteği-tr--en)
[![Çoklu Kampüs](https://img.shields.io/badge/ağ-Çoklu%20Kampüs%20(Franchise)-purple.svg)](#-çoklu-kampüs-ve-topluluk-ağı-franchise)

Üniversiteler, kampüsler ve yerel topluluklar için geliştirilmiş; üyelerin özgürce ve güvenle paylaşımlarda bulunabildiği, anketler ve eğlenceli etkinliklerle kampüsün nabzını tutan **yeni nesil anonim topluluk ve itiraf platformu**.

---

## 📌 Proje Hakkında

**Kampüs İtiraf**, öğrencilerin ve topluluk üyelerinin kimlik kaygısı taşımadan anılarını, düşüncelerini ve içlerini dökmek istedikleri hikayeleri paylaşabilecekleri modern bir dijital buluşma noktasıdır.

Geleneksel itiraf sayfalarının ötesine geçen platform; **akıllı yapay zeka moderasyonu**, **etkileşimli hikaye sahnesi**, **kampüs anketleri**, **ship (eşleştirme) panosu** ve **çoklu kampüs ağı** gibi modüllerle zenginleştirilmiş kapsamlı bir sosyal ekosistem sunar.

### 🎯 Neden Bu Platform?
- **Güvenli Anonimlik:** Kişisel verileri riske atmadan ifade özgürlüğü sağlar; siber zorbalık ve uygunsuz içerikleri yapay zeka ve moderasyon kuyruğuyla engeller.
- **Canlı ve Dinamik Etkileşim:** Statik metin paylaşımlarının yerine hikaye şeritleri, reaksiyonlar, mini anketler ve eşleştirme oyunları sunar.
- **Tam Kontrol ve Esneklik:** Topluluk yöneticileri için görsel sayfa düzenleme (PageBuilder), duyuru yönetimi ve esnek tema özelleştirme imkânı tanır.
- **Ölçeklenebilir Topluluk Ağı:** Tek bir kurulumla birden fazla üniversite veya fakülte için bağımsız alt topluluklar oluşturulabilir.

---

## 📸 Arayüz Önizlemesi

### 1. Ana Sayfa, Hikaye Sahnesi (Story Stage) ve Topluluk Akışı
![Ana Sayfa ve Topluluk Akışı Önizlemesi](docs/screenshots/home-preview.png)

### 2. Yönetim Paneli (Admin Dashboard) ve Sistem Genel Bakışı
![Yönetim Paneli ve Sistem Genel Bakışı Önizlemesi](docs/screenshots/admin-preview.png)

---

## ✨ Öne Çıkan Özellikler

### 🗣️ Anonim İtiraf ve Paylaşım Akışı
- **Özgürce Paylaşım:** Kullanıcılar ister tamamen anonim olarak, ister isteğe bağlı üye hesaplarıyla itiraf gönderebilir.
- **Kategoriler ve Etiketler:** Aşk, dersler, yurt yaşamı, kampüs dedikoduları ve sınavlar gibi tematik kategorilerle düzenli içerik akışı.
- **Duygu Reaksiyonları ve Yorumlar:** Beğenme, şaşırma, kalp gibi anlık tepkiler verme ve itiraflar altında seviyeli sohbet başlatma.
- **Öne Çıkanlar ve Trendler:** Topluluğun en çok ilgi gösterdiği paylaşımların vitrine çıkarılması.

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
- **Yapay Zeka Destekli Filtreleme:** Gönderileri otomatik inceleyen çoklu AI desteği (Gemini, Claude, OpenAI, DeepSeek, Groq).
- **Yasaklı Kelime & Küfür Koruması:** Hakaret ve nefret söylemini anında yakalayan, maskeleyen veya karantinaya alan otomatik filtre.
- **Topluluk Şikayet Mekanizması:** Rahatsız edici içeriklerin kullanıcılar tarafından tek tıkla moderasyon kuyruğuna bildirilmesi.
- **KVKK ve İtiraz Süreci:** İçerik kaldırma ve hak ihlali başvurularının şeffaf bir şekilde takip edilebildiği itiraz sorgulama sistemi.

### 🎨 Kişiselleştirilebilir Görünüm Sihirbazı
- **4 Yüzey Teması:** Açık (Light), Koyu (Dark), Gece Yarısı (Midnight) ve Okyanus (Ocean).
- **5 Vurgu Rengi:** Crimson (Kırmızı), Mavi, Zümrüt Yeşili, Camgöbeği ve Kehribar.
- **Tipografi Seçenekleri:** Modern dinamik yazı tipi (`Outfit`) veya samimi el yazısı hissi veren (`Caveat`).
- **Esnek Yerleşim:** Üst bar veya sol menü navigasyonu; tekli, ikili veya üçlü sütun akışı.

### 🏛️ Çoklu Kampüs ve Topluluk Ağı (Franchise)
- Tek bir merkezi sistemden birden çok üniversite, fakülte veya kulüp için özel alt alan adı (`*.localhost` veya özel alan adları) oluşturma.
- Her kampüsün kendi akışını, itiraflarını ve moderatörlerini bağımsız olarak yönetebilmesi.

### 🛠️ Görsel Sayfa Düzenleyici (PageBuilder) & Yönetim
- Kod yazmadan ana sayfa ve alt sayfaların bloklarını, bileşenlerini sürükle-bırak yöntemiyle düzenleme.
- Kapsamlı yönetici paneli üzerinden kullanıcı yetkilendirmesi, duyuru yönetimi ve detaylı içerik denetimi.

### 🌍 Çift Dil Desteği (TR / EN)
- Türkçe ve İngilizce dil desteği ile hem yerel hem de uluslararası öğrencilere hitap eden kusursuz kullanıcı deneyimi.

---

## 🚀 Hızlı Başlangıç

Projeyi yerel geliştirme ortamınızda Docker ile dakikalar içinde çalıştırabilirsiniz:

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
Konteynerler hazır olduğunda tarayıcınızdan aşağıdaki adreslere erişebilirsiniz:

| Sayfa | Türkçe Bağlantı | İngilizce Bağlantı |
|---|---|---|
| **Ana Sayfa / İtiraf Akışı** | `http://localhost:8081/tr/itiraflar` | `http://localhost:8081/en/confessions` |
| **İtiraf Gönder** | `http://localhost:8081/tr/itiraf-yaz` | `http://localhost:8081/en/submit-confession` |
| **Kampüs Ship Panosu** | `http://localhost:8081/tr/ship` | `http://localhost:8081/en/ship` |
| **İtiraz & KVKK Başvurusu** | `http://localhost:8081/tr/itiraz-basvurusu` | `http://localhost:8081/en/content-appeal` |
| **Yönetim Paneli Girişi** | `http://localhost:8081/tr/yonetim/oturum-ac` | `http://localhost:8081/en/admin/sign-in` |
| **Yönetim Paneli (Özet)** | `http://localhost:8081/tr/yonetim` | `http://localhost:8081/en/admin` |

> **Varsayılan Yönetici Bilgileri:**
> - Kullanıcı: `admin` (veya `admin@example.com`)
> - Şifre: `admin`

---

## 📚 Teknik Dokümantasyon

Mimari yapı, veritabanı şeması, eklenti geliştirme ve güvenlik standartları gibi teknik ayrıntılar için hazırlanan özel dokümanlar:

| Belge | Kapsam |
|---|---|
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Katmanlı MVC mimarisi, çekirdek (core) ve istek yaşam döngüsü |
| [`docs/SECURITY.md`](docs/SECURITY.md) | Güvenlik protokolleri, CSP, RBAC ve moderasyon denetimi |
| [`docs/EXTENSIONS.md`](docs/EXTENSIONS.md) | Modüler eklenti, tema ve kanca (hook) geliştirme rehberi |
| [`docs/PAGEBUILDER.md`](docs/PAGEBUILDER.md) | Sürükle-bırak sayfa slotları ve bileşen kütüphanesi mimarisi |
| [`docs/MULTISITE.md`](docs/MULTISITE.md) | Çoklu kampüs (franchise) altyapısı ve izolasyon prensipleri |
| [`docs/DOCKER.md`](docs/DOCKER.md) | Konteyner orkestrasyonu, performans optimizasyonu ve dağıtım |
| [`CHANGELOG.md`](CHANGELOG.md) | Sürüm notları ve değişiklik geçmişi |

---

## 📄 Lisans

Bu proje [MIT Lisansı](LICENSE) kapsamında açık kaynak olarak sunulmaktadır.
