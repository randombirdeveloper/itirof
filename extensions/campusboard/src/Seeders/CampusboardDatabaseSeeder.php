<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Campusboard\Entities\CampusboardListing;
use Extensions\Campusboard\Entities\CampusboardResponse;
use Extensions\Campusboard\Enums\CampusboardColumn;
use Extensions\Campusboard\Repositories\CampusboardListingRepository;
use Extensions\Campusboard\Repositories\CampusboardResponseRepository;

final readonly class CampusboardDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private CampusboardListingRepository $listings = new CampusboardListingRepository(),
        private CampusboardResponseRepository $responses = new CampusboardResponseRepository(),
    ) {}

    public function run(): void
    {
        if (count($this->listings->findAllOrdered(1)) > 0) {
            return;
        }

        $listing = $this->listings->save(new CampusboardListing([
            CampusboardColumn::BOARD_TYPE->value => 'lost_found',
            CampusboardColumn::TITLE->value => 'Merkez Kutuphane Mavi Termos',
            CampusboardColumn::DESCRIPTION->value => '2. kat calisma salonunda mavi termos bulundu, danismaya birakildi.',
            CampusboardColumn::LOCATION->value => 'Merkez Kutuphane',
            CampusboardColumn::AUTHOR_ALIAS->value => 'KutuphaneOkuru',
            CampusboardColumn::IS_RESOLVED->value => 0,
        ]));

        $lid = (int) ($listing->id() ?? 0);
        if ($lid > 0) {
            $this->responses->save(new CampusboardResponse([
                CampusboardColumn::LISTING_ID->value => $lid,
                CampusboardColumn::AUTHOR_ALIAS->value => 'TermosSahibi',
                CampusboardColumn::MESSAGE_TEXT->value => 'Cok tesekkurler, bugun teslim alacagim!',
            ]));
        }
    }
}
