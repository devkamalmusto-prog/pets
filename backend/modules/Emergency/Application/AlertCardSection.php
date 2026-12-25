<?php

declare(strict_types=1);

namespace Modules\Emergency\Application;

use Modules\Emergency\Domain\LostAlert;
use Modules\Pets\Application\Contracts\CardSection;
use Modules\Pets\Domain\CardAudience;
use Modules\Pets\Domain\Pet;

final class AlertCardSection implements CardSection
{
    public function key(): string
    {
        return 'alert';
    }

    public function build(Pet $pet, CardAudience $audience, bool $mayShowHealth): ?array
    {
        $alert = $audience === CardAudience::Emergency ? LostAlert::query()->active()->where('pet_id', $pet->id)->with(['governorate', 'city'])->first() : null;

        return $alert === null ? null : [
            'id' => $alert->id,
            'last_seen_at' => $alert->last_seen_at,
            'notes' => $alert->notes,
            'reward' => $alert->reward,
            'area' => implode('، ', array_filter([(string) $alert->governorate?->name, (string) $alert->city?->name, $alert->district])),
            'location' => $alert->location?->toArray(),
        ];
    }
}
