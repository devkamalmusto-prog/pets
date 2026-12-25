<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

enum CodePurpose: string
{
    case Verify = 'verify';
    case Reset = 'reset';
    /** A new email or phone number has to answer before it replaces the old one. */
    case Contact = 'contact';
}
