<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

/** What a manager may let one person of the team do in the name of the place. */
enum WorkAbility: string
{
    case Desk = 'desk';
    case Bills = 'bills';
    case Chat = 'chat';
    case Settings = 'settings';
    case Posts = 'posts';
    case Pets = 'pets';

    /** What is done at the reception desk. Any one of these opens it. */
    public const array AT_DESK = [self::Desk, self::Bills, self::Chat, self::Settings];

    public function icon(): string
    {
        return match ($this) {
            self::Desk => 'calendar-check',
            self::Bills => 'receipt',
            self::Chat => 'message-circle',
            self::Settings => 'settings',
            self::Posts => 'message-circle-heart',
            self::Pets => 'paw-print',
        };
    }
}
