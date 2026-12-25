<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

enum MemberRole: string
{
    case Manager = 'manager';
    case Vet = 'vet';
    case Staff = 'staff';
}
