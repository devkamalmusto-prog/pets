<?php

declare(strict_types=1);

namespace Modules\Search\Domain;

use Modules\Shared\Domain\Model;

/** @property string $words separated by commas */
final class Synonym extends Model
{
    protected $table = 'search_synonyms';
}
