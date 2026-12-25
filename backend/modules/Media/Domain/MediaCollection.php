<?php

declare(strict_types=1);

namespace Modules\Media\Domain;

/** Where a file is used decides who may see it, what it may be and how large its longest side gets. */
enum MediaCollection: string
{
    case Avatar = 'avatar';
    case Pet = 'pet';
    case Post = 'post';
    case Organization = 'organization';
    case Sighting = 'sighting';
    case Site = 'site';
    case Medical = 'medical';
    case License = 'license';

    public function isPrivate(): bool
    {
        return $this === self::Medical || $this === self::License;
    }

    public function maxEdge(): int
    {
        return match ($this) {
            self::Avatar => 640,
            self::Medical, self::License => 2200,
            default => 1600,
        };
    }

    /** @return list<string> */
    public function mimes(): array
    {
        $images = ['image/jpeg', 'image/png', 'image/webp'];

        return $this->isPrivate() ? [...$images, 'application/pdf'] : $images;
    }

    public function openToGuests(): bool
    {
        return $this === self::Sighting;
    }
}
