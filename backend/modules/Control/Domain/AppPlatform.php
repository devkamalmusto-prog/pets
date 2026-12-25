<?php

declare(strict_types=1);

namespace Modules\Control\Domain;

enum AppPlatform: string
{
    case Android = 'android';
    case Ios = 'ios';
}
