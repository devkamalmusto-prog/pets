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
    case Receipt = 'receipt';
    case Chat = 'chat';
    case Host = 'host';
    case Design = 'design';

    public function isPrivate(): bool
    {
        return in_array($this, [self::Medical, self::License, self::Receipt, self::Chat], true);
    }

    public function maxEdge(): int
    {
        return match ($this) {
            self::Avatar => 640,
            self::Design => 1600,
            self::Medical, self::License, self::Receipt => 2200,
            default => 4000,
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
