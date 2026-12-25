<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

/** Who is reading a pet's card. It decides how much each module adds to it. */
enum CardAudience
{
    case Anyone;
    case Adopter;
    case Emergency;
    case Caretaker;
    case Vet;
}
