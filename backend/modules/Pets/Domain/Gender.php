<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

enum Gender: string
{
    case Male = 'male';
    case Female = 'female';
}
