<?php

declare(strict_types=1);

return [
    'errors.internal' => 'Sunucu tarafında beklenmeyen bir hata oluştu.',
    'errors.not_found' => 'İstenen kaynak bulunamadı.',
    'errors.method_not_allowed' => 'Bu rota için kullanılan HTTP yöntemine izin verilmiyor.',
    'errors.unauthorized' => 'Bu kaynağa erişmek için oturum açmanız gerekiyor.',
    'errors.forbidden' => 'Bu işlemi gerçekleştirmek için yetkiniz yok.',
    'errors.validation' => 'Gönderilen veriler geçersiz.',
    'errors.too_many_requests' => 'Çok fazla istek gönderildi. Lütfen daha sonra tekrar deneyin.',
    'errors.csrf_invalid' => 'Güvenlik anahtarı geçersiz veya süresi dolmuş.',
    'errors.container.not_found' => 'Konteyner içinde :name servisi bulunamadı.',
    'errors.container.circular' => ':name çözümlenirken döngüsel bağımlılık tespit edildi.',
    'errors.container.unresolvable' => ':name bağımlılığı çözümlenemedi.',
    'errors.file.outside_root' => 'İzin verilen kök dizin dışındaki dosyalara erişim yasaktır.',
    'errors.file.not_found' => 'İstenen dosya bulunamadı.',
    'errors.config.invalid' => 'Geçersiz yapılandırma değeri.',
    'errors.database.query' => 'Veritabanı sorgu hatası oluştu.',
    'errors.database.optimistic_lock' => 'Kayıt başka bir işlem tarafından güncellendi.',
    'errors.entity.mass_assignment' => ':field alanı toplu atamaya kapalıdır.',
    'errors.extension.invalid' => 'Eklenti bildirimi veya yapısı geçersiz.',
    'errors.extension.dependency' => 'Eklenti bağımlılık gereksinimleri karşılanmıyor.',
    'errors.extension.dependent_attached' => 'Bağımlı eklentiler etkin durumdayken bu eklenti ayrılamaz veya kaldırılamaz.',
    'errors.extension.integrity' => 'Eklenti paketi bütünlük doğrulaması başarısız oldu.',
    'errors.component.invalid' => 'Tema veya eklenti bileşen tanımı geçersiz.',
    'errors.component.not_found' => 'İstenen bileşen kayıt defterinde bulunamadı.',
    'errors.upload.invalid' => 'Yüklenen dosya türüne veya biçimine izin verilmiyor.',
    'errors.upload.too_large' => 'Yüklenen dosya izin verilen azami boyutu aşıyor.',
    'errors.security.ssrf_blocked' => 'Giden istek güvenlik politikası tarafından engellendi.',
    'errors.security.open_redirect' => 'Harici yönlendirme güvenlik politikası tarafından engellendi.',
    'errors.user.not_found' => 'Kullanıcı bulunamadı.',
];
