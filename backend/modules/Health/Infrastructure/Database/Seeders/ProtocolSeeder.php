<?php

declare(strict_types=1);

namespace Modules\Health\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Health\Domain\Protocol;
use Modules\Health\Domain\RecordKind;
use Modules\Taxonomy\Domain\Species;

/** Common starting routines. A veterinarian on the team should review them in the admin area before launch. */
final class ProtocolSeeder extends Seeder
{
    /** species => [Arabic, English, kind, first age in weeks, repeat in days, mandatory] */
    private const array ROUTINES = [
        'cat' => [
            ['اللقاح الثلاثي', 'Core vaccine (FVRCP)', RecordKind::Vaccine, 8, 365, true],
            ['لقاح السعار', 'Rabies vaccine', RecordKind::Vaccine, 12, 365, true],
            ['دواء الديدان', 'Deworming', RecordKind::Deworming, 6, 90, false],
            ['فحص سنوي', 'Yearly check-up', RecordKind::Visit, 52, 365, false],
        ],
        'dog' => [
            ['اللقاح الخماسي', 'Core vaccine (DHPP)', RecordKind::Vaccine, 8, 365, true],
            ['لقاح السعار', 'Rabies vaccine', RecordKind::Vaccine, 12, 365, true],
            ['لقاح اللبتوسبيرا', 'Leptospirosis vaccine', RecordKind::Vaccine, 12, 365, false],
            ['دواء الديدان', 'Deworming', RecordKind::Deworming, 6, 90, false],
            ['فحص سنوي', 'Yearly check-up', RecordKind::Visit, 52, 365, false],
        ],
        'rabbit' => [['فحص سنوي', 'Yearly check-up', RecordKind::Visit, 26, 365, false]],
        'bird' => [['فحص سنوي', 'Yearly check-up', RecordKind::Visit, 26, 365, false]],
    ];

    public function run(): void
    {
        if (Protocol::query()->exists()) {
            return;
        }

        foreach (self::ROUTINES as $key => $routines) {
            $species = Species::query()->where('key', $key)->sole();
            foreach ($routines as [$ar, $en, $kind, $weeks, $days, $mandatory]) {
                Protocol::query()->create([
                    'species_id' => $species->id, 'name' => compact('ar', 'en'), 'kind' => $kind,
                    'min_age_weeks' => $weeks, 'repeat_days' => $days, 'is_mandatory' => $mandatory,
                ]);
            }
        }
    }
}
