<?php

declare(strict_types=1);

namespace Modules\Search\Domain;

use Modules\Shared\Domain\ValueObjects\GeoPoint;

/** What a module publishes about one of its records. */
final readonly class SearchEntry
{
    /** @param list<string|null> $words extra text to find it by, never shown */
    public function __construct(
        public string $title,
        public string $link,
        public string $icon,
        public ?string $subtitle = null,
        public ?string $imageId = null,
        public array $words = [],
        public ?string $speciesId = null,
        public ?string $governorateId = null,
        public ?string $cityId = null,
        public ?GeoPoint $location = null,
        public bool $verified = false,
    ) {}
}
