<?php

declare(strict_types=1);

namespace Modules\Search\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Search\Domain\Synonym;

/** Names people really type. The team adds more in its lists. */
final class SynonymSeeder extends Seeder
{
    private const array GROUPS = [
        'قطة، قط، بسة، بس، هر، هرة، قطط، cat, kitten',
        'كلب، كلاب، جرو، dog, puppy',
        'أرنب، أرانب، rabbit, bunny',
        'عصفور، عصافير، طير، طيور، bird',
        'ببغاء، كوكتيل، parrot, cockatiel',
        'حصان، خيل، فرس، horse',
        'سلحفاة، سلاحف، turtle, tortoise',
        'عيادة، بيطري، بيطرية، مستوصف، clinic, vet',
        'طبيب، دكتور، دكتورة، doctor',
        'لقاح، تطعيم، تلقيح، vaccine',
        'ضائع، مفقود، ضايع، lost, missing',
        'تبني، للتبني، adoption',
        'فندق، استضافة، إيواء، boarding, hotel',
    ];

    public function run(): void
    {
        if (Synonym::withTrashed()->doesntExist()) {
            foreach (self::GROUPS as $words) {
                Synonym::query()->create(['words' => $words]);
            }
        }
    }
}
