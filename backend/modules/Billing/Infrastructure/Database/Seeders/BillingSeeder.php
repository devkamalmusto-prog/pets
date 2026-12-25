<?php

declare(strict_types=1);

namespace Modules\Billing\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Billing\Domain\PaymentMethod;
use Modules\Billing\Domain\Plan;

/** Starting plans and ways to pay. Everything here is edited from the admin area. */
final class BillingSeeder extends Seeder
{
    /** Arabic and English name, pets, months, price, offer, featured, Arabic and English summary */
    private const array PLANS = [
        ['بداية مجانية', 'Free start', 1, 1, 0, null, false, 'جرّب كل شيء لمدة شهر', 'Try everything for a month'],
        ['حيوان واحد', 'One pet', 1, 1, 5, 4, false, 'لصديق واحد، شهراً بشهر', 'For one friend, month by month'],
        ['العائلة', 'Family', 3, 1, 12, 9, true, 'حتى ثلاثة حيوانات في حساب واحد', 'Up to three pets in one account'],
        ['حيوان واحد لسنة', 'One pet, yearly', 1, 12, 60, 39, false, 'ادفع مرة وارتح سنة', 'Pay once and relax for a year'],
        ['العائلة لسنة', 'Family, yearly', 3, 12, 144, 89, false, 'أفضل سعر للبيت المليء بالحيوانات', 'Best price for a full house'],
    ];

    private const array FEATURES = [
        'ar' => "بطاقة ورمز QR دائم\nسجل طبي ومواعيد وأدوية\nشجرة عائلة مع الصور\nأشكال كثيرة لرمز QR\nبلاغ فقدان فوري",
        'en' => "A card and a permanent QR code\nMedical record, visits and medicines\nFamily tree with photos\nMany looks for the QR code\nInstant lost pet report",
    ];

    /** Closed until an administrator writes the account to pay to. */
    private const array METHODS = [
        ['سيريتل كاش', 'Syriatel Cash', 'smartphone', true], ['MTN كاش', 'MTN Cash', 'smartphone', true],
        ['حوالة بنكية', 'Bank transfer', 'landmark', true], ['نقداً في المكتب', 'Cash at the office', 'banknote', false],
    ];

    public function run(): void
    {
        if (Plan::query()->withTrashed()->doesntExist()) {
            foreach (self::PLANS as $sort => [$ar, $en, $pets, $months, $price, $offer, $featured, $summaryAr, $summaryEn]) {
                Plan::query()->create([
                    'name' => compact('ar', 'en'), 'summary' => ['ar' => $summaryAr, 'en' => $summaryEn], 'features' => self::FEATURES,
                    'pet_limit' => $pets, 'months' => $months, 'price_usd' => $price, 'offer_usd' => $offer, 'is_featured' => $featured, 'sort' => $sort,
                ]);
            }
        }
        if (PaymentMethod::query()->withTrashed()->doesntExist()) {
            foreach (self::METHODS as $sort => [$ar, $en, $icon, $needsReference]) {
                PaymentMethod::query()->create(['name' => compact('ar', 'en'), 'icon' => $icon, 'needs_reference' => $needsReference, 'is_active' => false, 'sort' => $sort]);
            }
        }
    }
}
