<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

enum MemberRole: string
{
    case Manager = 'manager';
    case Vet = 'vet';
    case Staff = 'staff';

    /** @return list<WorkAbility> what a new person of this role may do until the manager decides otherwise */
    public function abilities(): array
    {
        return match ($this) {
            self::Manager => WorkAbility::cases(),
            self::Vet => [WorkAbility::Desk, WorkAbility::Bills, WorkAbility::Chat, WorkAbility::Posts],
            self::Staff => [WorkAbility::Desk, WorkAbility::Chat],
        };
    }
}
