<?php

declare(strict_types=1);

namespace Modules\Geo\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Geo\Domain\City;
use Modules\Geo\Domain\Country;
use Modules\Geo\Domain\Governorate;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/** Syria: 14 governorates and their areas. Pins mark approximate centres, to open the map near the right place. */
final class GeoSeeder extends Seeder
{
    public function run(): void
    {
        $syria = Country::query()->firstOrCreate(
            ['iso_code' => 'SY'],
            ['name' => ['ar' => 'سوريا', 'en' => 'Syria'], 'phone_code' => '963'],
        );

        /** @var list<array{ar: string, en: string, at: array{float, float}, areas: list<array{string, string, float, float}>}> $governorates */
        $governorates = json_decode((string) file_get_contents(__DIR__.'/syria.json'), true, flags: JSON_THROW_ON_ERROR);

        foreach ($governorates as $sort => $row) {
            $governorate = Governorate::query()->firstOrCreate(['slug' => Str::slug($row['en'])], [
                'country_id' => $syria->id,
                'name' => ['ar' => $row['ar'], 'en' => $row['en']],
                'location' => new GeoPoint(...$row['at']),
                'sort' => $sort,
            ]);

            foreach ($row['areas'] as $order => [$ar, $en, $lat, $lng]) {
                City::query()->firstOrCreate(['governorate_id' => $governorate->id, 'slug' => Str::slug($en)], [
                    'name' => ['ar' => $ar, 'en' => $en],
                    'location' => new GeoPoint($lat, $lng),
                    'sort' => $order,
                ]);
            }
        }
    }
}
