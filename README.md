# Modüler PHP Çerçevesi & Kampüs İtiraf / Topluluk Platformu (`v1.11.0`)

Güvenli, modüler ve alan-bağımsız (domain-agnostic) bir PHP 8.4+ çekirdeği (`App\`) üzerine inşa edilmiş; tüm iş mantığının çalışma zamanında takılıp çıkarılabilen **eklentiler (`extensions/*`)**, tüm görsel çıktının ise miras alınabilir **temalar (`themes/*`)** üzerinden sunulduğu modern web uygulama çerçevesi ve topluluk platformu.

> **Durum:** `v1.11.0` — Faz 0–72 tamamlandı (`146` PHPUnit testi, `PHPStan level: max`, `@PER-CS2.0`, `<= 300` satır dosya sınırı). Ayrıntılar için [`MEMORY.md`](MEMORY.md) ve [`docs/ROADMAP.md`](docs/ROADMAP.md) dosyalarına bakın.

---

## Ekran Görüntüleri ve Arayüz Önizlemesi

### 1. Ana Sayfa, Hikaye Sahnesi (Story Stage), İtiraf Akışı, Anket ve Ship Widget'ları
![Ana Sayfa ve Topluluk Akışı Önizlemesi](docs/screenshots/home-preview.svg)

### 2. Yönetim Paneli (Admin Panel), PageBuilder Slot Editörü ve Tema Yöneticisi
![Yönetim Paneli ve PageBuilder Önizlemesi](docs/screenshots/admin-preview.svg)

---

## Temel Mimari İlkeler

- **Alan-Bağımsız Çekirdek (`app/`):** Çekirdekte hiçbir sabit ürün, blog, forum veya CMS kodu bulunmaz; tüm alan özellikleri `extensions/*` altında yaşar.
- **Katmanlı MVC Mimarisi:** `Controller → Service → Repository → Entity` katmanları, PSR-7/15/17 HTTP hattı ve erişilebilir `ui_*` Twig bileşen kütüphanesi.
- **Yalnızca Fluent ORM & `SchemaBuilder`:** Zincirlenebilir sorgular (`find`, `findAll`, `where`, `whereNull`, `with`, `increment`, `save`, `update`, `delete`) ve akıcı migrasyonlar (`SchemaBuilder` + `TableBlueprint`). `app/Database/` dışında ham SQL (`SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE TABLE`) yasaktır.
- **Sıfır Sabit Kodlama (Zero Hardcoding):** Durumlar, sütunlar, rotalar, kancalar (hooks) ve izinler `BackedEnum` olarak tanımlanır; tüm metinler ve URL dilimleri iki dillidir (`tr` / `en`).
- **Güvenlik Odaklı Tasarım:** İstek başına kriptografik nonce'lu sıkı CSP (`style-src 'self'`, `script-src 'self' 'nonce-...'`), Subresource Integrity (`sha384`), RBAC, CSRF koruması (`CsrfMiddleware`), rota duyarlı hız sınırlama (`RateLimitMiddleware`), SSRF koruması ve çoklu site (`SiteContext`) izolasyonu.
- **Kompakt ve Yorumsuz Kod:** Tüm kaynak dosyalar `<= 300` satırdır ve sıfır yorum satırı içerir (`CodebaseArchitectureTest` ile denetlenir).

---

## Teknoloji Yığını

| Katman | Teknoloji |
|---|---|
| **Dil & Çalışma Zamanı** | PHP `8.4+` / `8.5` (`php-fpm-alpine`), `declare(strict_types=1)` |
| **Veritabanı** | MariaDB `11.4` (`InnoDB`, `utf8mb4_unicode_ci`) / Testlerde bellek içi SQLite |
| **Önbellek & Oturum** | Redis `7.4` (çoklu site ad alanı izoleli) + otomatik çöp toplama destekli `FileCache` |
| **Şablon & Arayüz** | Twig `3.30` (`autoescape: html`) + `ui_*` bileşenleri + kendi barındırdığı `Outfit` & `Caveat` yazı tipleri |
| **Web Sunucusu** | Nginx `1.27` (`docker/nginx/default.conf`, `deploy/hosting/nginx.vps.conf`) |
| **Kalite Kapıları (QA)** | PHPUnit `12.5` (`146` test), PHPStan `2.3` (`level: max`), PHP-CS-Fixer (`@PER-CS2.0`) |

---

## Adım Adım Kurulum Rehberi (Docker ile Hızlı Kurulum)

### Ön Gereksinimler
- **Docker Desktop** (veya Docker Engine + Docker Compose v2)
- **Git**
- Port `8081` (Web) ve isteğe bağlı `8082` (`phpMyAdmin` - `dev` profili) boş olmalıdır.

### 1. Depoyu Klonlayın ve Ortam Dosyasını Hazırlayın

```bash
git clone https://github.com/randombirdeveloper/itiraf.git
cd itiraf
cp .env.example .env
```

> **Not:** `./secrets/` dizininde geliştirme ortamı için varsayılan `db_password.txt`, `db_root_password.txt`, `redis_password.txt` ve `app_key.txt` dosyaları mevcuttur. Üretim (`production`) ortamında bu dosyaları güçlü rastgele değerlerle güncelleyin.

### 2. Docker Konteynerlerini Başlatın

```bash
docker compose up -d --build
```

Konteynerlerin durumunu kontrol edin (`nginx`, `php`, `mariadb`, `redis` servislerinin `Up (healthy)` olduğundan emin olun):

```bash
docker compose ps
```

### 3. Bağımlılıkları Yükleyin, Veritabanını ve Eklentileri Hazırlayın

```bash
docker compose exec php composer install
docker compose exec php php bin/console migrate
docker compose exec php php bin/console db:seed
docker compose exec php php bin/console assets:publish
docker compose exec php php bin/console cache:clear
```

### 4. Tüm Eklentileri Etkinleştirin (İlk Kurulumda)

```bash
docker compose exec php php bin/console ext:attach menu
docker compose exec php php bin/console ext:attach pagebuilder
docker compose exec php php bin/console ext:attach confession
docker compose exec php php bin/console ext:attach auth
docker compose exec php php bin/console ext:attach poll
docker compose exec php php bin/console ext:attach announcement
docker compose exec php php bin/console ext:attach wordfilter
docker compose exec php php bin/console ext:attach aimoderation
docker compose exec php php bin/console ext:attach report
docker compose exec php php bin/console ext:attach ship
docker compose exec php php bin/console ext:attach franchise
docker compose exec php php bin/console db:seed
docker compose exec php php bin/console assets:publish
```

---

## Uygulamaya Erişim ve Varsayılan Bilgiler

Kurulum tamamlandığında tarayıcınızdan aşağıdaki adreslere erişebilirsiniz:

| Sayfa / Servis | Türkçe URL | İngilizce URL |
|---|---|---|
| **Ana Sayfa (İtiraflar)** | `http://localhost:8081/tr/itiraflar` | `http://localhost:8081/en/confessions` |
| **Anonim İtiraf Yaz** | `http://localhost:8081/tr/itiraf-yaz` | `http://localhost:8081/en/submit-confession` |
| **İtiraz & Başvuru Sorgu** | `http://localhost:8081/tr/itiraz-basvurusu` | `http://localhost:8081/en/content-appeal` |
| **KVKK Aydınlatma Metni** | `http://localhost:8081/tr/kvkk-aydinlatma` | `http://localhost:8081/en/privacy-notice` |
| **Kampüs Ship Panosu** | `http://localhost:8081/tr/ship` | `http://localhost:8081/en/ship` |
| **Franchise Topluluklar** | `http://localhost:8081/tr/topluluklar` | `http://localhost:8081/en/communities` |
| **Üye Giriş / Kayıt** | `http://localhost:8081/tr/giris` | `http://localhost:8081/en/login` |
| **Yönetim Paneli Girişi** | `http://localhost:8081/tr/yonetim/oturum-ac` | `http://localhost:8081/en/admin/sign-in` |
| **Yönetim Paneli (Özet)** | `http://localhost:8081/tr/yonetim` | `http://localhost:8081/en/admin` |

### Varsayılan Yönetici (Admin) Hesabı
- **Kullanıcı Adı / E-posta:** `admin` (veya `admin@example.com`)
- **Şifre:** `admin`

### Geliştirme Araçları (`phpMyAdmin`)
`phpMyAdmin` arayüzünü `127.0.0.1:8082` üzerinde başlatmak için `dev` profilini kullanın:

```bash
docker compose --profile dev up -d
```

---

## Yüklü Temalar ve Eklentiler

### Temalar (`themes/`)
- **`default` (`vendor/default-theme`):** 4 sekmeli canlı görünüm widget'ı (`light`, `dark`, `midnight`, `ocean` yüzey modları; `crimson`, `blue`, `emerald`, `cyan`, `amber` vurgu renkleri; `Outfit` dinamik ve `Caveat` el yazısı font seçenekleri; `header` / `sidebar` navigasyon ve `1` / `2` / `3` sütun yerleşim düzenleri).
- **`admin-default` (`vendor/admin-default-theme`) & `admin-ocean` (`vendor/admin-ocean-theme`):** Yönetim paneli temaları; varsayılan tema görünüm yöneticisi (`RouteName::ADMIN_THEME_SETTINGS`) içerir.

### Eklentiler (`extensions/`)
| Eklenti | Ad Alanı | Açıklama |
|---|---|---|
| `confession` | `Extensions\Confession` | Hikaye sahnesi (`story-stage`), anonim itiraf gönderimi, kategoriler, etiketler, yorumlar, reaksiyonlar, itiraz (`appeal`) ve KVKK matrisi |
| `poll` | `Extensions\Poll` | Kenar çubuğu haftalık anketleri, forum anket panosu ve itiraf içi anketler (`/tr/anketler/oy-ver`) |
| `pagebuilder` | `Extensions\Pagebuilder` | Sürükle-bırak destekli, versiyonlu ve geri alınabilir (rollback) sayfa slotu ve bileşen ağacı düzenleyicisi |
| `menu` | `Extensions\Menu` | Çok dilli üst menü, alt bilgi (footer) ve mobil çekmece navigasyon yönetimi |
| `ship` | `Extensions\Ship` | Kampüs isim eşleştirme, uyum yüzdesi ve anonim oylama panosu |
| `report` | `Extensions\Report` | İçerik bildirim modalı ve merkezi moderasyon vaka kuyruğu |
| `wordfilter` | `Extensions\Wordfilter` | Yasaklı kelime/kalıp yakalama, maskeleme ve otomatik karantina |
| `aimoderation` | `Extensions\Aimoderation` | Çoklu sağlayıcı (`Gemini`, `OpenAI`, `Claude`, `DeepSeek`, `Groq`) destekli yapay zeka içerik moderasyonu |
| `announcement` | `Extensions\Announcement` | Duyuru bandı ve kenar çubuğu duyuru kartları |
| `auth` | `Extensions\Auth` | Bağımsız açılıp kapatılabilen üye kayıt/giriş sistemi ve kimlik doğrulama portalı |
| `franchise` | `Extensions\Franchise` | Joker alt alan adı (`*.localhost`) tabanlı çoklu site (multisite) topluluk ağı ve SSO |
| `example` | `Extensions\Example` | Referans eklenti şablonu |

---

## Konsol (CLI) Komutları ve Kalite Kapıları

```bash
docker compose exec php php bin/console list
docker compose exec php php bin/console route:list
docker compose exec php php bin/console ext:list
docker compose exec php php bin/console theme:list
docker compose exec php php bin/console migrate
docker compose exec php php bin/console migrate:rollback
docker compose exec php php bin/console db:seed
docker compose exec php php bin/console assets:publish
docker compose exec php php bin/console cache:clear
```

Kalite kapılarını (testler, statik analiz ve kod stili) çalıştırmak için:

```bash
docker compose exec php vendor/bin/phpunit
docker compose exec php vendor/bin/phpstan analyse --memory-limit=512M
docker compose exec -e PHP_CS_FIXER_IGNORE_ENV=1 php vendor/bin/php-cs-fixer fix --config=.php-cs-fixer.dist.php --dry-run --diff
```

---

## Dizin Yapısı ve Dokümantasyon

```text
app/            Çekirdek çerçeve (Kernel, Controllers, Services, Repositories, Entities, DTO, Enums, Middleware)
config/         Ortam değişkeni tabanlı yapılandırma dosyaları
database/       Çekirdek fluent migrasyonlar ve başlangıç verileri (seeders)
resources/      Çekirdek dil dosyaları (en/tr) ve yeniden kullanılabilir Twig UI bileşenleri (ui_*)
themes/         Genel ve yönetim temaları (default, admin-default, admin-ocean)
extensions/     Modüler alan ve platform eklentileri (12 eklenti)
assets/         Çekirdek ES modül kaynakları ve derlenmiş çıktılar
public/         Web kök dizini (index.php ve yayınlanmış statik varlıklar)
storage/        Günlükler, önbellek (storage/cache) ve yüklemeler
tests/          Unit, Integration, Feature ve Architecture test paketleri
docker/         Sertleştirilmiş Docker konteyner yapılandırmaları
deploy/         Üretim VPS ve paylaşımlı barındırma yapılandırmaları
docs/           Mimari, güvenlik, test, çoklu dil ve operasyonel belgeler
agent.md        Bağlayıcı mühendislik ve mimari kurallar
MEMORY.md       Canlı proje durumu ve değişiklik günlüğü
```

| Belge | İçerik |
|---|---|
| [`agent.md`](agent.md) | Bağlayıcı mühendislik kuralları ve kalite kapıları |
| [`MEMORY.md`](MEMORY.md) | Canlı proje durumu, envanter bağlantıları ve değişiklik geçmişi |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Katmanlar, çekirdek, ORM, çoklu site izolasyonu ve istek yaşam döngüsü |
| [`docs/SECURITY.md`](docs/SECURITY.md) | Güvenlik politikası, CSP, RBAC ve denetim kontrol listesi |
| [`docs/EXTENSIONS.md`](docs/EXTENSIONS.md) | Eklenti, tema, bileşen ve kanca (hook) sözleşmeleri |
| [`docs/PAGEBUILDER.md`](docs/PAGEBUILDER.md) | PageBuilder slot mimarisi ve bileşen şeması |
| [`docs/DOCKER.md`](docs/DOCKER.md) | Docker konteyner ve alt alan adı altyapısı |
| [`CHANGELOG.md`](CHANGELOG.md) | Sürüm geçmişi |

---

## Lisans

MIT Lisansı. Ayrıntılar için [`LICENSE`](LICENSE) dosyasına bakın.
