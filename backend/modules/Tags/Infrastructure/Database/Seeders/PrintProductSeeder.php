<?php

declare(strict_types=1);

namespace Modules\Tags\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Tags\Domain\PrintProduct;

/** Starting products and prices, edited from the admin area. */
final class PrintProductSeeder extends Seeder
{
    /** Arabic and English name, icon, shape, price, offer, Arabic and English summary */
    private const array PRODUCTS = [
        ['سوارة رقبة', 'Neck band', 'link', 'bracelet', 8, 6, 'سوارة ناعمة على الرقبة وعليها الرمز', 'A soft band around the neck with the code on it'],
        ['قلادة دائرية', 'Round tag', 'circle-dot', 'round', 6, 5, 'تُعلَّق في الطوق', 'Hangs from the collar'],
        ['قلادة عظمة', 'Bone tag', 'bone', 'bone', 6, 5, 'شكل عظمة للكلاب', 'Bone shaped, for dogs'],
        ['قلادة سمكة', 'Fish tag', 'fish', 'fish', 6, 5, 'شكل سمكة للقطط', 'Fish shaped, for cats'],
        ['كبسولة معدنية', 'Metal capsule', 'badge-check', 'capsule', 9, 7, 'معدن محفور لا يتقشر', 'Engraved metal that never peels'],
        ['ملصق كف', 'Paw sticker', 'paw-print', 'paw', 3, null, 'للقفص أو صندوق السفر', 'For a cage or a travel box'],
        ['بطاقة محفظة', 'Wallet card', 'id-card', 'card', 4, null, 'بقياس بطاقة البنك', 'The size of a bank card'],
    ];

    public function run(): void
    {
        if (PrintProduct::query()->withTrashed()->exists()) {
            return;
        }
        foreach (self::PRODUCTS as $sort => [$ar, $en, $icon, $shape, $price, $offer, $summaryAr, $summaryEn]) {
            PrintProduct::query()->create([
                'name' => compact('ar', 'en'), 'summary' => ['ar' => $summaryAr, 'en' => $summaryEn], 'icon' => $icon, 'shape' => $shape, 'price_usd' => $price, 'offer_usd' => $offer, 'sort' => $sort,
            ]);
        }
    }
}
