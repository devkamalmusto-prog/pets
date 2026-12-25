<?php

declare(strict_types=1);

namespace Modules\Lineage\Application;

use Modules\Pets\Application\Contracts\CardSection;
use Modules\Pets\Domain\CardAudience;
use Modules\Pets\Domain\Pet;

/** The family on the public card, for owners who are happy to show it. */
final class FamilyCardSection implements CardSection
{
    public function __construct(private readonly FamilyChart $chart) {}

    public function key(): string
    {
        return 'family';
    }

    public function build(Pet $pet, CardAudience $audience, bool $mayShowHealth): ?array
    {
        if (! $pet->qr->allows('show_family')) {
            return null;
        }
        $chart = $this->chart->draw($pet, public: true);

        return array_filter($chart) === [] ? null : [...$chart, 'ancestors' => (object) $chart['ancestors']];
    }
}
