<?php

declare(strict_types=1);

namespace Modules\Taxonomy\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Taxonomy\Domain\Breed;
use Modules\Taxonomy\Domain\Species;

final class TaxonomySeeder extends Seeder
{
    /** key => [Arabic, English, icon, breeds] */
    private const array SPECIES = [
        'cat' => ['قط', 'Cat', 'cat', [
            ['بلدي', 'Local shorthair'], ['شيرازي', 'Persian'], ['سيامي', 'Siamese'], ['أنغورا تركي', 'Turkish Angora'], ['سكوتش فولد', 'Scottish Fold'],
            ['بريطاني قصير الشعر', 'British Shorthair'], ['ماين كون', 'Maine Coon'], ['راغدول', 'Ragdoll'], ['بنغال', 'Bengal'], ['سفينكس', 'Sphynx'], ['هملايا', 'Himalayan'], ['مختلط', 'Mixed'],
        ]],
        'dog' => ['كلب', 'Dog', 'dog', [
            ['بلدي', 'Local breed'], ['سلوقي', 'Saluki'], ['راعي ألماني', 'German Shepherd'], ['غولدن ريتريفر', 'Golden Retriever'], ['لابرادور', 'Labrador Retriever'],
            ['هاسكي', 'Siberian Husky'], ['روت وايلر', 'Rottweiler'], ['بيتبول', 'Pit Bull Terrier'], ['دوبرمان', 'Doberman'], ['كانغال', 'Kangal'], ['شيواوا', 'Chihuahua'],
            ['بودل', 'Poodle'], ['شيتزو', 'Shih Tzu'], ['بيشون', 'Bichon Frise'], ['بوميرانيان', 'Pomeranian'], ['كوكر سبانيل', 'Cocker Spaniel'], ['بيغل', 'Beagle'], ['مالينو', 'Belgian Malinois'], ['مختلط', 'Mixed'],
        ]],
        'bird' => ['طائر', 'Bird', 'bird', [
            ['كناري', 'Canary'], ['حسون', 'Goldfinch'], ['بادجي', 'Budgerigar'], ['كوكتيل', 'Cockatiel'], ['روز', 'Lovebird'], ['كاسكو', 'African Grey'], ['حمام', 'Pigeon'], ['فينش', 'Finch'],
        ]],
        'rabbit' => ['أرنب', 'Rabbit', 'rabbit', [['بلدي', 'Local rabbit'], ['هولندي', 'Dutch'], ['لوب', 'Holland Lop'], ['أنغورا', 'Angora']]],
        'fish' => ['سمك', 'Fish', 'fish', [['ذهبية', 'Goldfish'], ['بيتا', 'Betta'], ['غوبي', 'Guppy'], ['سيكليد', 'Cichlid']]],
        'turtle' => ['سلحفاة', 'Turtle', 'turtle', [['برية', 'Tortoise'], ['مائية', 'Pond turtle']]],
        'hamster' => ['هامستر', 'Hamster', 'rat', [['سوري', 'Syrian'], ['قزم', 'Dwarf']]],
        'squirrel' => ['سنجاب', 'Squirrel', 'squirrel', []],
        'other' => ['نوع آخر', 'Other', 'paw-print', []],
    ];

    public function run(): void
    {
        foreach (array_keys(self::SPECIES) as $sort => $key) {
            [$ar, $en, $icon, $breeds] = self::SPECIES[$key];
            $species = Species::query()->firstOrCreate(['key' => $key], ['name' => compact('ar', 'en'), 'icon' => $icon, 'sort' => $sort]);

            foreach ($breeds as [$breedAr, $breedEn]) {
                Breed::query()->firstOrCreate(
                    ['species_id' => $species->id, 'slug' => Str::slug($breedEn)],
                    ['name' => ['ar' => $breedAr, 'en' => $breedEn]],
                );
            }
        }
    }
}
