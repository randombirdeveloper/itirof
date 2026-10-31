<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Socialstudio\Entities\SocialstudioExport;
use Extensions\Socialstudio\Enums\SocialstudioColumn;

final class SocialstudioExportRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return SocialstudioExport::class;
    }

    public function findRecent(int $limit = 20): EntityCollection
    {
        return $this->query()
            ->orderBy(SocialstudioColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function save(SocialstudioExport $export): SocialstudioExport
    {
        return $export->save();
    }
}
