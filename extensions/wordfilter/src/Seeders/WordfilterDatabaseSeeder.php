<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Wordfilter\DTO\Request\StoreWordfilterTermRequest;
use Extensions\Wordfilter\Enums\WordfilterMatchMode;
use Extensions\Wordfilter\Repositories\WordfilterSettingRepository;
use Extensions\Wordfilter\Services\WordfilterService;

final readonly class WordfilterDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private WordfilterSettingRepository $settings = new WordfilterSettingRepository(),
        private WordfilterService $service = new WordfilterService(),
    ) {}

    public function run(): void
    {
        $map = $this->settings->getMap();
        if (!isset($map['enabled'])) {
            $this->settings->upsert('enabled', '1');
        }
        if (!isset($map['reveal_term'])) {
            $this->settings->upsert('reveal_term', '1');
        }
        $this->service->storeTerms(new StoreWordfilterTermRequest(
            terms: "kumarhane, yasadisi-bahis, dolandirici-link",
            match_mode: WordfilterMatchMode::CONTAINS->value,
        ));
    }
}
