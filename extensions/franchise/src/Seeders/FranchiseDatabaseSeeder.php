<?php

declare(strict_types=1);

namespace Extensions\Franchise\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Franchise\Enums\FranchiseNetworkMode;
use Extensions\Franchise\Repositories\FranchiseSettingRepository;

final readonly class FranchiseDatabaseSeeder implements SeederInterface
{
    private const array DEFAULT_SETTINGS = [
        'root_domain' => 'itirof.com',
        'network_mode' => FranchiseNetworkMode::GENERAL_HUB->value,
        'allow_applications' => '1',
        'reserved_subdomains' => 'www,admin,yonetim,api,mail,cdn,assets,static,root,master,support,ns1,ns2,smtp,imap,pop,ftp,dev,staging,test',
        'wizard_completed' => '0',
    ];

    public function __construct(
        private FranchiseSettingRepository $settings = new FranchiseSettingRepository(),
    ) {}

    public function run(): void
    {
        foreach (self::DEFAULT_SETTINGS as $key => $value) {
            if ($this->settings->getValue($key, '__missing__') === '__missing__') {
                $this->settings->setValue($key, $value);
            }
        }
    }
}
