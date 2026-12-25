<?php

declare(strict_types=1);

namespace Modules\Directory\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Directory\Domain\Service;
use Modules\Directory\Domain\Specialty;

final class DirectorySeeder extends Seeder
{
    private const array SPECIALTIES = [
        ['طب عام', 'General practice'], ['جراحة', 'Surgery'], ['أمراض جلدية', 'Dermatology'], ['أسنان', 'Dentistry'],
        ['أشعة وتصوير', 'Imaging'], ['قلب', 'Cardiology'], ['عيون', 'Ophthalmology'], ['طيور وحيوانات صغيرة', 'Birds and small animals'],
    ];

    private const array SERVICES = [
        ['لقاحات', 'Vaccination', 'syringe'], ['جراحة', 'Surgery', 'scissors'], ['مخبر', 'Lab', 'test-tube'], ['تصوير', 'Imaging', 'scan-line'],
        ['زيارات منزلية', 'Home visits', 'house'], ['مبيت', 'Boarding', 'bed-single'], ['عناية وقص', 'Grooming', 'bath'], ['تدريب', 'Training', 'bone'],
        ['تبنٍّ', 'Adoption', 'heart-handshake'], ['إنقاذ', 'Rescue', 'siren'], ['زرع شريحة', 'Microchipping', 'nfc'], ['مستلزمات وغذاء', 'Food and supplies', 'shopping-bag'],
    ];

    public function run(): void
    {
        if (Specialty::query()->doesntExist()) {
            foreach (self::SPECIALTIES as [$ar, $en]) {
                Specialty::query()->create(['name' => compact('ar', 'en')]);
            }
        }
        if (Service::query()->doesntExist()) {
            foreach (self::SERVICES as [$ar, $en, $icon]) {
                Service::query()->create(['name' => compact('ar', 'en'), 'icon' => $icon]);
            }
        }
    }
}
