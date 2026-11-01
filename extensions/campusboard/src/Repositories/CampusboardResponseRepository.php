<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Campusboard\Entities\CampusboardResponse;
use Extensions\Campusboard\Enums\CampusboardColumn;

final class CampusboardResponseRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return CampusboardResponse::class;
    }

    public function findForListing(int $listingId, int $limit = 30): EntityCollection
    {
        return $this->query()
            ->where(CampusboardColumn::LISTING_ID, $listingId)
            ->orderBy(CampusboardColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function save(CampusboardResponse $response): CampusboardResponse
    {
        return $response->save();
    }

    public function deleteByListingId(int $listingId): void
    {
        $this->query()->where(CampusboardColumn::LISTING_ID, $listingId)->delete();
    }
}
