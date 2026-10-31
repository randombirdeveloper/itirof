<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Services;

use App\Contracts\SanitizerInterface;
use App\Support\Sanitizer;
use Extensions\Campusboard\DTO\Request\ResolveCampusboardListingRequest;
use Extensions\Campusboard\DTO\Request\StoreCampusboardListingRequest;
use Extensions\Campusboard\Entities\CampusboardListing;
use Extensions\Campusboard\Enums\CampusboardColumn;
use Extensions\Campusboard\Repositories\CampusboardListingRepository;

final readonly class CampusboardService
{
    public function __construct(
        private CampusboardListingRepository $listings = new CampusboardListingRepository(),
        private SanitizerInterface $sanitizer = new Sanitizer(),
    ) {}

    public function listBoard(): array
    {
        $items = [];
        foreach ($this->listings->findAllOrdered(40) as $listing) {
            if ($listing instanceof CampusboardListing) {
                $items[] = $this->formatListing($listing);
            }
        }

        return ['listings' => $items];
    }

    public function storeListing(StoreCampusboardListingRequest $request): array
    {
        $type = in_array($request->board_type, ['lost_found', 'roommate', 'course_notes'], true) ? $request->board_type : 'lost_found';
        $saved = $this->listings->save(new CampusboardListing([
            CampusboardColumn::BOARD_TYPE->value => $type,
            CampusboardColumn::TITLE->value => $this->sanitizer->cleanText($request->title),
            CampusboardColumn::DESCRIPTION->value => $this->sanitizer->cleanText($request->description),
            CampusboardColumn::LOCATION->value => $this->sanitizer->cleanText($request->location),
            CampusboardColumn::AUTHOR_ALIAS->value => $this->sanitizer->cleanText($request->author_alias),
            CampusboardColumn::IS_RESOLVED->value => 0,
        ]));

        return $this->formatListing($saved);
    }

    public function toggleResolve(ResolveCampusboardListingRequest $request): array
    {
        $listing = $this->listings->findById($request->listing_id);
        if (!$listing instanceof CampusboardListing) {
            return [];
        }
        $listing->fill([CampusboardColumn::IS_RESOLVED->value => $listing->isResolved() ? 0 : 1]);

        return $this->formatListing($this->listings->save($listing));
    }

    private function formatListing(CampusboardListing $listing): array
    {
        return [
            'id' => (int) ($listing->id() ?? 0),
            'board_type' => $listing->boardType(),
            'title' => $listing->title(),
            'description' => $listing->description(),
            'location' => $listing->location(),
            'author_alias' => $listing->authorAlias(),
            'is_resolved' => $listing->isResolved(),
        ];
    }
}
