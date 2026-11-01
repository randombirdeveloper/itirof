<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Services;

use App\Contracts\ContentScreenerInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\ContentScreeningSubject;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\NotFoundException;
use App\Support\Sanitizer;
use Extensions\Campusboard\DTO\Request\DeleteCampusboardListingRequest;
use Extensions\Campusboard\DTO\Request\ResolveCampusboardListingRequest;
use Extensions\Campusboard\DTO\Request\StoreCampusboardListingRequest;
use Extensions\Campusboard\DTO\Request\UpdateCampusboardListingRequest;
use Extensions\Campusboard\Entities\CampusboardListing;
use Extensions\Campusboard\Enums\CampusboardColumn;
use Extensions\Campusboard\Repositories\CampusboardListingRepository;
use Extensions\Campusboard\Repositories\CampusboardResponseRepository;

final readonly class CampusboardService
{
    public function __construct(
        private CampusboardListingRepository $listings = new CampusboardListingRepository(),
        private SanitizerInterface $sanitizer = new Sanitizer(),
        private ?ContentScreenerInterface $screener = null,
        private ?TranslatorInterface $translator = null,
        private CampusboardResponseRepository $responses = new CampusboardResponseRepository(),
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
        $cleanTitle = $this->sanitizer->cleanText($request->title);
        $cleanDesc = $this->sanitizer->cleanText($request->description);
        $cleanLoc = $this->sanitizer->cleanText($request->location);
        $cleanAlias = $this->sanitizer->cleanText($request->author_alias);

        $screening = $this->screener?->screen(new ContentScreeningSubject(
            'campusboard.listing',
            [
                'title' => $cleanTitle,
                'description' => $cleanDesc,
                'location' => $cleanLoc,
                'author_alias' => $cleanAlias,
            ],
            $this->translator?->locale() ?? Locale::EN,
        ));
        if ($screening !== null) {
            if ($screening->isRejected()) {
                throw new \App\Exceptions\ValidationException(['description' => [LangKey::ERROR_VALIDATION->value]]);
            }
            $cleanTitle = $screening->maskedField('title', $cleanTitle);
            $cleanDesc = $screening->maskedField('description', $cleanDesc);
            $cleanLoc = $screening->maskedField('location', $cleanLoc);
            $cleanAlias = $screening->maskedField('author_alias', $cleanAlias);
        }

        $saved = $this->listings->save(new CampusboardListing([
            CampusboardColumn::BOARD_TYPE->value => $type,
            CampusboardColumn::TITLE->value => $cleanTitle,
            CampusboardColumn::DESCRIPTION->value => $cleanDesc,
            CampusboardColumn::LOCATION->value => $cleanLoc,
            CampusboardColumn::AUTHOR_ALIAS->value => $cleanAlias,
            CampusboardColumn::IS_RESOLVED->value => 0,
        ]));

        return $this->formatListing($saved);
    }

    public function toggleResolve(ResolveCampusboardListingRequest $request): array
    {
        $listing = $this->listings->findById($request->listing_id);
        if (!$listing instanceof CampusboardListing) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $listing->fill([CampusboardColumn::IS_RESOLVED->value => $listing->isResolved() ? 0 : 1]);

        return $this->formatListing($this->listings->save($listing));
    }

    public function updateListing(UpdateCampusboardListingRequest $request): array
    {
        $listing = $this->listings->findById($request->listing_id);
        if (!$listing instanceof CampusboardListing || $listing->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $type = in_array($request->board_type, ['lost_found', 'roommate', 'course_notes'], true) ? $request->board_type : 'lost_found';
        $listing->set(CampusboardColumn::BOARD_TYPE, $type);
        $listing->set(CampusboardColumn::TITLE, $this->sanitizer->cleanText($request->title));
        $listing->set(CampusboardColumn::LOCATION, $this->sanitizer->cleanText($request->location));

        return $this->formatListing($this->listings->save($listing));
    }

    public function deleteListing(DeleteCampusboardListingRequest $request): void
    {
        $listing = $this->listings->findById($request->listing_id);
        if (!$listing instanceof CampusboardListing || $listing->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $this->responses->deleteByListingId((int) $listing->id());
        $this->listings->deleteListing($listing);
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
