<?php

declare(strict_types=1);

namespace Modules\Tags\Application;

use Modules\Pets\Application\Contracts\CardSection;
use Modules\Pets\Domain\CardAudience;
use Modules\Pets\Domain\Pet;
use Modules\Tags\Domain\QrDesign;
use Modules\Tags\Http\Resources\LookResource;

/** The card shows the pet's code in the look its owner chose. */
final class DesignCardSection implements CardSection
{
    public function key(): string
    {
        return 'look';
    }

    public function build(Pet $pet, CardAudience $audience, bool $mayShowHealth): array
    {
        $design = QrDesign::query()->with(QrDesign::PICTURES)->where('pet_id', $pet->id)->where('is_main', true)->first();

        return (new LookResource($design))->resolve();
    }
}
