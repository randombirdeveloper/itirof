<?php

declare(strict_types=1);

return [
    'cli.migrate.done' => 'Göç işlemleri başarıyla çalıştırıldı.',
    'cli.rollback.done' => 'Göç işlemleri başarıyla geri alındı.',
    'cli.seed.done' => 'Veritabanı başlangıç verileri başarıyla yüklendi.',
    'cli.cache.cleared' => 'Uygulama önbelleği temizlendi.',
    'cli.route.list' => 'Kayıtlı rotalar listelendi.',
    'cli.extension.done' => ':name eklentisi için işlem tamamlandı.',
    'cli.make.done' => ':name başarıyla oluşturuldu.',
    'cli.assets.published' => 'Statik varlıklar public/assets/dist dizinine yayımlandı.',
    'cli.unknown_command' => 'Bilinmeyen CLI komutu: :command.',
    'cli.queue.work_done' => ':count kuyruk işi işlendi.',
    'cli.queue.retry_done' => ':count başarısız iş yeniden kuyruğa alındı.',
    'cli.queue.failed_list' => 'Toplam başarısız iş: :count.',
    'cli.queue.prune_done' => ':count eski başarısız iş temizlendi.',
    'cli.schedule.run_done' => 'Zamanı gelen :count görev çalıştırıldı.',
    'cli.optimize.done' => 'Platform önbellekleri ısıtıldı ve optimize edildi (:count bileşen).',
    'cli.optimize.cleared' => 'Optimize edilmiş platform önbellekleri temizlendi.',
];
