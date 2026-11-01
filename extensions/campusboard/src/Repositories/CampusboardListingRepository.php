<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Campusboard\Entities\CampusboardListing;
use Extensions\Campusboard\Enums\CampusboardColumn;

final class CampusboardListingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return CampusboardListing::class;
    }

    public function findById(int $id): ?CampusboardListing
    {
        $found = $this->query()->find($id);

        return $found instanceof CampusboardListing ? $found : null;
    }

    public function findAllOrdered(int $limit = 40): EntityCollection
    {
        return $this->query()
            ->orderBy(CampusboardColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function save(CampusboardListing $listing): CampusboardListing
    {
        return $listing->save();
    }

    public function deleteListing(CampusboardListing $listing): void
    {
        $listing->forceDelete();
    }
}
