<?php

declare(strict_types=1);

namespace Modules\Chat\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Modules\Chat\Domain\StickerPack;
use Modules\Media\Application\StoreUpload;
use Modules\Media\Domain\MediaCollection;

/** The stickers people begin with. The team adds more, or takes these away, in the lists of the admin area. */
final class StickerSeeder extends Seeder
{
    private const array PACKS = [
        'cats' => ['cat', ['ar' => 'قطط', 'en' => 'Cats']],
        'dogs' => ['dog', ['ar' => 'كلاب', 'en' => 'Dogs']],
        'rabbits' => ['rabbit', ['ar' => 'أرانب', 'en' => 'Rabbits']],
        'birds' => ['bird', ['ar' => 'طيور', 'en' => 'Birds']],
    ];

    private const array MOODS = [
        'hello' => ['ar' => 'مرحباً', 'en' => 'Hello'],
        'love' => ['ar' => 'أحببته', 'en' => 'Love it'],
        'laugh' => ['ar' => 'أضحكني', 'en' => 'Laughing'],
        'sad' => ['ar' => 'حزين', 'en' => 'Sad'],
        'sleep' => ['ar' => 'نعسان', 'en' => 'Sleepy'],
        'angry' => ['ar' => 'غاضب', 'en' => 'Angry'],
        'wow' => ['ar' => 'مدهش', 'en' => 'Wow'],
        'thanks' => ['ar' => 'شكراً', 'en' => 'Thank you'],
    ];

    public function run(StoreUpload $store): void
    {
        if (StickerPack::withTrashed()->exists()) {
            return;
        }
        foreach (array_keys(self::PACKS) as $place => $key) {
            [$icon, $name] = self::PACKS[$key];
            $pack = StickerPack::query()->create(['name' => $name, 'icon' => $icon, 'sort_order' => $place]);
            foreach (array_keys(self::MOODS) as $order => $mood) {
                $file = new UploadedFile(__DIR__."/stickers/{$key}/{$mood}.webp", "{$mood}.webp", 'image/webp', test: true);
                $pack->stickers()->create(['name' => self::MOODS[$mood], 'picture_id' => $store->handle($file, MediaCollection::Site, null)->id, 'sort_order' => $order]);
            }
        }
    }
}
