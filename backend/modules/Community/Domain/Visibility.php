<?php

declare(strict_types=1);

namespace Modules\Community\Domain;

enum Visibility: string
{
    case Everyone = 'everyone';
    case Followers = 'followers';
}
