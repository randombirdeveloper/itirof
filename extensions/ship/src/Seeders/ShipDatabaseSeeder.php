<?php

declare(strict_types=1);

namespace Extensions\Ship\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Ship\DTO\Request\CreateShipPairRequest;
use Extensions\Ship\Entities\ShipName;
use Extensions\Ship\Enums\ShipGender;
use Extensions\Ship\Repositories\ShipNameRepository;
use Extensions\Ship\Repositories\ShipSettingRepository;
use Extensions\Ship\Services\ShipService;

final readonly class ShipDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private ShipNameRepository $names = new ShipNameRepository(),
        private ShipSettingRepository $settings = new ShipSettingRepository(),
        private ShipService $service = new ShipService(),
    ) {}

    public function run(): void
    {
        $map = $this->settings->getMap();
        if (!isset($map['enabled'])) {
            $this->settings->upsert('enabled', '1');
        }
        if (!isset($map['require_moderation'])) {
            $this->settings->upsert('require_moderation', '0');
        }

        $this->names->seedCatalogIfEmpty(ShipGender::MALE, ShipMaleNamesCatalog::all());
        $this->names->seedCatalogIfEmpty(ShipGender::FEMALE, ShipFemaleNamesCatalog::all());

        $males = $this->names->findActiveByGender(ShipGender::MALE, 6)->all();
        $females = $this->names->findActiveByGender(ShipGender::FEMALE, 6)->all();
        $sampleNotes = [
            'Kütüphane terasında en çok yakıştırılan ikili.',
            'Mühendislik kantininde herkesin konuştuğu uyum.',
            'Bahar şenliğinin favori kampüs eşleşmesi.',
            'Sabah amfisinin en tatlı enerjisi.',
        ];

        $count = min(count($males), count($females), count($sampleNotes));
        for ($i = 0; $i < $count; $i++) {
            $m = $males[$i] ?? null;
            $f = $females[$i] ?? null;
            $maleId = $m instanceof ShipName ? (int) ($m->id() ?? 0) : 0;
            $femaleId = $f instanceof ShipName ? (int) ($f->id() ?? 0) : 0;
            if ($maleId > 0 && $femaleId > 0) {
                $this->service->createPair(
                    new CreateShipPairRequest($maleId, $femaleId, $sampleNotes[$i]),
                    'seed-voter-' . $i,
                );
            }
        }
    }
}
