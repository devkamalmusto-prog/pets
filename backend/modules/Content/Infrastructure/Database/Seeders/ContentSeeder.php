<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Domain\Faq;
use Modules\Content\Domain\SiteText;

final class ContentSeeder extends Seeder
{
    private const array TEXTS = [
        'hero_title' => ['لكل حيوان هوية', 'Every pet has an identity'],
        'hero_subtitle' => ['بطاقة ورمز QR وسجل طبي وشجرة عائلة لحيوانك، ومجتمع يساعدك إذا ضاع.', 'A card, a QR tag, a medical record and a family tree for your pet, and people who help if it gets lost.'],
        'seo_title' => ['بيتي | هوية رقمية وسجل طبي للحيوانات الأليفة في سوريا', 'Pety | Digital identity and medical records for pets in Syria'],
        'seo_description' => ['أنشئ بطاقة تعريف برمز QR لحيوانك، واحفظ لقاحاته ومواعيده، واعثر على الأطباء والعيادات والحيوانات المفقودة قربك.', 'Create a QR identity card for your pet, keep its vaccines and appointments, and find vets, clinics and lost pets near you.'],
    ];

    private const array FAQS = [
        ['ماذا يرى من يمسح بطاقة حيواني؟', 'يرى الاسم والصورة والنوع، وما اخترت أنت إظهاره. رقمك مخفي في الوضع العادي، ويظهر فقط إذا أبلغت عن فقدانه وسمحت بذلك.', 'What does someone see when they scan my pet’s card?', 'The name, photo and species, plus what you chose to show. Your number is hidden in normal mode. It appears only if you report the pet lost and allow it.'],
        ['ماذا أفعل إذا ضاع حيواني؟', 'افتح ملفه واضغط "أبلغ عن فقدانه"، وحدد آخر مكان شوهد فيه. تتحول بطاقته إلى وضع الطوارئ، ونبلّغ المستخدمين القريبين من المكان.', 'What do I do if my pet is lost?', 'Open its file, choose “Report lost” and mark where it was last seen. The card switches to emergency mode, and we tell users near that place.'],
        ['هل أستطيع تعديل سجل كتبه الطبيب؟', 'لا. السجل المختوم من طبيب بيطري لا يُعدّل ولا يُحذف. إذا احتاج تصحيحاً يضيف الطبيب سجلاً جديداً يشير إليه.', 'Can I edit a record written by a vet?', 'No. A record sealed by a veterinarian cannot be changed or deleted. If it needs a correction, the vet adds a new record that points to it.'],
        ['ماذا يحدث لسجل حيواني إذا انتقل إلى مالك جديد؟', 'ينتقل معه كاملاً: البطاقة والرمز والسجل الطبي وشجرة العائلة. يتم النقل بعد موافقة الطرفين.', 'What happens to the record when my pet gets a new owner?', 'Everything moves with it: the card, the code, the medical record and the family tree. Both people have to agree first.'],
    ];

    public function run(): void
    {
        foreach (self::TEXTS as $key => [$ar, $en]) {
            SiteText::query()->firstOrCreate(['key' => $key], ['value' => compact('ar', 'en')]);
        }

        if (Faq::query()->doesntExist()) {
            foreach (self::FAQS as $sort => [$questionAr, $answerAr, $questionEn, $answerEn]) {
                Faq::query()->create([
                    'question' => ['ar' => $questionAr, 'en' => $questionEn],
                    'answer' => ['ar' => $answerAr, 'en' => $answerEn],
                    'sort' => $sort,
                ]);
            }
        }
    }
}
