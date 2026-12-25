<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Billing\Application\DecidePayment;
use Modules\Billing\Application\Subscribe;
use Modules\Billing\Domain\ExchangeRate;
use Modules\Billing\Domain\PaymentMethod;
use Modules\Billing\Domain\Plan;
use Modules\Community\Application\PublishPost;
use Modules\Community\Application\Toggle;
use Modules\Community\Domain\Group;
use Modules\Community\Domain\Report;
use Modules\Content\Domain\Block;
use Modules\Content\Domain\Page;
use Modules\Control\Domain\AppPlatform;
use Modules\Control\Domain\AppRelease;
use Modules\Directory\Application\CreateOrganization;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Directory\Domain\Service;
use Modules\Directory\Domain\Specialty;
use Modules\Directory\Domain\VetProfile;
use Modules\Emergency\Application\RecordSighting;
use Modules\Emergency\Application\ReportLost;
use Modules\Emergency\Domain\LostAlert;
use Modules\Geo\Domain\City;
use Modules\Health\Application\SaveRecord;
use Modules\Health\Domain\Appointment;
use Modules\Health\Domain\Medicine;
use Modules\Health\Domain\Protocol;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Lineage\Domain\WrittenRelative;
use Modules\Media\Application\StoreUpload;
use Modules\Media\Domain\MediaCollection;
use Modules\Messaging\Domain\Broadcast;
use Modules\Occasions\Application\PlanOccasion;
use Modules\Pets\Application\RegisterPet;
use Modules\Pets\Domain\AdoptionRequest;
use Modules\Pets\Domain\CareStay;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetStatus;
use Modules\Tags\Application\OrderPrint;
use Modules\Tags\Application\SaveDesign;
use Modules\Tags\Domain\Look;
use Modules\Tags\Domain\PrintProduct;
use Modules\Taxonomy\Domain\Breed;
use Modules\Taxonomy\Domain\Species;
use RuntimeException;

/**
 * A small, made-up neighbourhood to try the app with. Never part of a normal install:
 * php artisan db:seed --class='Database\Seeders\DemoSeeder'. Every password is Password1.
 */
final class DemoSeeder extends Seeder
{
    public function __construct(
        private readonly RegisterPet $registerPet,
        private readonly StoreUpload $storeUpload,
        private readonly SaveRecord $saveRecord,
        private readonly PublishPost $publish,
        private readonly CreateOrganization $createOrganization,
        private readonly Toggle $toggle,
        private readonly Subscribe $subscribe,
        private readonly DecidePayment $decidePayment,
        private readonly PlanOccasion $planOccasion,
        private readonly SaveDesign $saveDesign,
        private readonly OrderPrint $orderPrint,
        private readonly RecordSighting $recordSighting,
    ) {}

    public function run(ReportLost $reportLost): void
    {
        if (app()->isProduction() || User::query()->where('email', 'owner@pety.test')->exists()) {
            throw new RuntimeException('The demo data belongs to an empty development database.');
        }

        $admin = $this->person('مدير المنصة', 'admin', Role::ADMIN, 'دمشق');
        $this->person('مشرف المجتمع', 'moderator', Role::MODERATOR, 'حمص');
        $sarah = $this->person('سارة الأحمد', 'owner', Role::OWNER, 'دمشق');
        $omar = $this->person('عمر حداد', 'omar', Role::OWNER, 'حلب');
        $manager = $this->person('رنا منصور', 'org', Role::OWNER, 'دمشق');
        $hala = $this->vet('هالة نصر', 'vet', 'دمشق');
        $this->vet('كريم سلوم', 'vet2', 'اللاذقية');
        $this->billing($admin, $sarah, $omar);

        $luna = $this->pet($sarah, 'لونا', 'cat', 'female', '2022-04-10', 'catface', 'turkish-van', ['color' => 'أبيض ورمادي', 'temperament' => 'هادئة وتحب الأطفال', 'weight_kg' => 4.1]);
        $rex = $this->pet($sarah, 'ريكس', 'dog', 'male', '2020-09-01', 'dogface', 'golden-retriever', ['color' => 'بني ذهبي', 'allergies' => 'الدجاج', 'emergency_instructions' => 'ودود. نادِه باسمه بهدوء.', 'weight_kg' => 24]);
        $simba = $this->pet($omar, 'سيمبا', 'cat', 'male', '2021-01-15', 'cat', 'turkish-van');
        $this->pet($omar, 'لوكي', 'dog', 'male', '2023-06-20', 'dog', 'golden-retriever');

        $this->health($luna, $sarah, $hala);
        $this->organizations($manager, $sarah);

        $reportLost->open($rex, $sarah, [
            ...$this->place('دمشق'), 'last_seen_at' => now()->subHours(5), 'notes' => 'يرتدي طوقاً بنفسجياً.', 'reward' => 'مكافأة لمن يجده',
        ]);
        $this->community($sarah, $omar, $luna, $simba);
        $this->family($luna);
        $this->schedule($luna, $rex, $hala);
        $this->occasions($sarah, $omar, $luna, $simba);
        $this->looks($luna, $sarah);
        $this->orders($admin, $sarah, $luna, $rex);
        $this->waiting($sarah, $omar, $luna);
        $this->control($admin);
        $this->call(DemoLifeSeeder::class);
    }

    /** What the team manages from the control center: a section of the first page, versions of the app and a sent message. */
    private function control(User $admin): void
    {
        Block::query()->create([
            'title' => ['ar' => 'يوم التلقيح المجاني', 'en' => 'Free vaccination day'],
            'body' => ['ar' => 'كل سبت في عيادات دمشق وحلب. أحضر حيوانك وهويته، واللقاح علينا.', 'en' => 'Every Saturday at clinics in Damascus and Aleppo. Bring your pet and its identity. The vaccine is on us.'],
            'button' => ['ar' => 'العيادات القريبة', 'en' => 'Clinics near you'],
            'link' => '/directory', 'icon' => 'syringe', 'picture_id' => $this->photo('dog', MediaCollection::Site, $admin), 'is_shown' => true,
        ]);
        foreach (AppPlatform::cases() as $platform) {
            AppRelease::query()->create(['platform' => $platform, 'version' => '0.9.0', 'notes' => ['ar' => 'النسخة التجريبية.', 'en' => 'The trial version.'], 'is_required' => false, 'is_stopped' => true]);
            AppRelease::query()->create(['platform' => $platform, 'version' => '1.0.0', 'notes' => ['ar' => 'أول نسخة لكل الناس.', 'en' => 'The first version for everyone.'], 'is_required' => false, 'is_stopped' => false]);
        }
        Broadcast::query()->create([
            'author_id' => $admin->id, 'text' => ['ar' => 'تلقيح مجاني يوم السبت في دمشق وحلب.', 'en' => 'Free vaccination on Saturday in Damascus and Aleppo.'],
            'link' => '/directory', 'push' => true, 'mail' => false, 'people_count' => 6, 'pushed_count' => 4, 'finished' => true,
        ]);
    }

    /** A made-up rate and account numbers, so that every step of a purchase can be tried. */
    private function billing(User $admin, User ...$subscribers): void
    {
        ExchangeRate::query()->create(['rate' => 120, 'round_to' => 5, 'created_by' => $admin->id]);
        PaymentMethod::query()->update(['is_active' => true, 'instructions' => ['ar' => 'حوّل المبلغ إلى الرقم التجريبي 0900000000 ثم اكتب رقم العملية.', 'en' => 'Send the amount to the demo number 0900000000, then write the transfer number.']]);
        $family = Plan::query()->where('is_featured', true)->firstOrFail();
        foreach ($subscribers as $person) {
            $payment = $this->subscribe->handle($person, $family, ['method_id' => PaymentMethod::query()->firstOrFail()->id, 'reference' => (string) random_int(100000, 999999)]);
            $this->decidePayment->confirm($payment->id, $admin);
        }
    }

    private function family(Pet $luna): void
    {
        $relatives = [
            ['ancestor', 's', 'فهد', 2019, 'cat'], ['ancestor', 'd', 'ياسمين', 2020, 'catface'], ['ancestor', 'ss', 'سلطان', 2015, null], ['ancestor', 'sd', 'لؤلؤة', 2016, null],
            ['ancestor', 'ds', 'برق', 2014, null], ['ancestor', 'dd', 'نجمة', 2016, 'cat'], ['ancestor', 'dds', 'رعد', 2011, null], ['sibling', null, 'توتو', 2022, 'cat'],
        ];
        foreach ($relatives as [$kind, $place, $name, $year, $photo]) {
            WrittenRelative::query()->create([
                'pet_id' => $luna->id, 'kind' => $kind, 'place' => $place, 'name' => $name, 'birth_year' => $year, 'breed_id' => $luna->breed_id,
                'photo_id' => $photo ? $this->photo($photo, MediaCollection::Pet, $luna->owner) : null,
            ]);
        }
    }

    private function schedule(Pet $luna, Pet $rex, VetProfile $vet): void
    {
        Appointment::query()->create(['pet_id' => $luna->id, 'vet_profile_id' => $vet->id, 'kind' => 'visit', 'title' => 'مراجعة بعد اللقاح', 'starts_at' => now()->addDays(3)->setTime(8, 30)]);
        Appointment::query()->create(['pet_id' => $rex->id, 'kind' => 'lab', 'title' => 'تحليل دم', 'starts_at' => now()->addDays(9)->setTime(14, 0)]);
        Medicine::query()->create([
            'pet_id' => $luna->id, 'vet_profile_id' => $vet->id, 'name' => 'فيتامين للشعر', 'dose' => 'نصف مل', 'times_per_day' => 2,
            'starts_on' => today()->subDays(2), 'ends_on' => today()->addDays(8), 'instructions' => 'بعد الطعام.',
        ]);
    }

    private function occasions(User $sarah, User $omar, Pet $luna, Pet $simba): void
    {
        $this->planOccasion->create($omar, $simba, [
            'kind' => 'outing', 'title' => 'نزهة القطط في الحديقة', 'about' => 'لقاء هادئ، والقطط بأطواقها.', 'starts_at' => now()->addDays(6)->setTime(13, 0),
            'is_public' => true, 'max_guests' => 12, 'address' => 'الحديقة العامة', 'photo_id' => $this->photo('cat', MediaCollection::Pet, $omar), ...$this->place('حلب'),
        ]);
        $this->planOccasion->create($sarah, $luna, [
            'kind' => 'marriage', 'title' => 'زواج لونا وسيمبا', 'starts_at' => now()->addDays(20)->setTime(15, 0), 'is_public' => false, 'guest_code' => $simba->qr->code, ...$this->place('دمشق'),
        ]);
    }

    private function looks(Pet $luna, User $sarah): void
    {
        $photo = $this->photo('cat', MediaCollection::Design, $sarah);
        foreach ([['الأساسي', []], ['للسوارة', ['shape' => 'bracelet', 'dots' => 'round', 'ink' => '#0f5c46', 'accent' => '#7c3aed', 'caption' => 'أنا لونا']], ['عظمة', ['shape' => 'bone', 'center' => 'species', 'ink' => '#a3143a', 'accent' => '#f5b83d']],
            ['ألوان', ['shape' => 'cat', 'dots' => 'heart', 'corners' => 'round', 'pupils' => 'heart', 'ink' => '#5b1a99', 'ink_2' => '#c2185b', 'ink_3' => '#0b5f7a', 'blend' => 'confetti', 'eye' => '#5b1a99', 'pupil' => '#c2185b', 'accent' => '#f0a23c', 'accent_2' => '#c2185b']],
            ['صورتها', ['shape' => 'round', 'center' => 'picture', 'center_size' => 'large', 'ink_2' => '#0b5f47', 'eye' => '#3e0a69', 'veil' => 80, 'caption' => 'لونا', 'note' => '0944 111 222']]] as [$name, $look]) {
            $pictures = ($look['center'] ?? null) === 'picture' ? ['picture_id' => $photo, 'backdrop_id' => $photo] : ['picture_id' => null, 'backdrop_id' => null];
            $this->saveDesign->add($luna, ['name' => $name, 'look' => [...Look::DEFAULT, ...$look], ...$pictures]);
        }
    }

    /** One order ready to print and one whose payment still waits for the admin. */
    private function orders(User $admin, User $sarah, Pet $luna, Pet $rex): void
    {
        $method = PaymentMethod::query()->firstOrFail()->id;
        $products = PrintProduct::query()->orderBy('sort')->get()->keyBy('shape');
        foreach ([[$luna, 'bracelet', 1], [$rex, 'bone', 2]] as [$pet, $shape, $quantity]) {
            $order = $this->orderPrint->handle($sarah, $pet, $products[$shape], null, [
                'quantity' => $quantity, 'receiver' => $sarah->name, 'phone' => $sarah->phone, 'address' => 'شارع الجلاء، بناء 12', ...$this->place('دمشق'),
            ], ['method_id' => $method, 'reference' => (string) random_int(100000, 999999)]);
            if ($pet->is($luna)) {
                $this->decidePayment->confirm($order->payment->id, $admin);
            }
        }
    }

    /** What waits for an answer: an adoption request, a report, a sighting and a pet in a sitter's care. */
    private function waiting(User $sarah, User $omar, Pet $luna): void
    {
        AdoptionRequest::query()->create(['pet_id' => Pet::query()->where('name', 'مشمش')->valueOrFail('id'), 'user_id' => $sarah->id, 'message' => 'لدينا بيت هادئ وشرفة محمية، ولونا تحب الصحبة.']);
        Report::query()->create(['reporter_id' => $omar->id, 'subject_type' => 'post', 'subject_id' => DB::table('posts')->where('author_id', $sarah->id)->value('id'), 'reason' => 'other', 'note' => 'بلاغ تجريبي']);
        $this->recordSighting->handle(LostAlert::query()->with('pet.owner')->firstOrFail(), ['location' => $this->place('دمشق')['location'], 'phone' => $omar->phone, 'note' => 'كان قرب الحديقة.', 'seen_at' => now()->subHour()], 'person');
        CareStay::query()->create(['pet_id' => $luna->id, 'token' => Str::random(40), 'caretaker_name' => 'ليان', 'caretaker_phone' => $omar->phone, 'notes' => 'تأكل مرتين، وتنام قرب النافذة.', 'starts_on' => today(), 'ends_on' => today()->addDays(4)]);
        Page::query()->create(['slug' => 'privacy', 'is_published' => true, 'title' => ['ar' => 'خصوصيتك', 'en' => 'Your privacy'], 'summary' => ['ar' => 'ما يظهر على البطاقة وما يبقى لك.', 'en' => 'What a card shows and what stays yours.'], 'body' => ['ar' => 'أنت تقرر ما يظهر على بطاقة حيوانك من تبويب البطاقة. رقم هاتفك مخفي حتى تسمح بعرضه.', 'en' => 'You decide what your pet’s card shows. Your phone number stays hidden until you allow it.']]);
    }

    private function person(string $name, string $login, string $role, string $governorate): User
    {
        return User::factory()->role($role)->create([
            'name' => $name, 'slug' => $login, 'email' => "{$login}@pety.test", ...$this->place($governorate),
        ])->refresh();
    }

    private function vet(string $name, string $login, string $governorate): VetProfile
    {
        return VetProfile::query()->create([
            'user_id' => $this->person($name, $login, Role::VET, $governorate)->id,
            'slug' => "dr-{$login}",
            'specialty_id' => Specialty::query()->firstOrFail()->id,
            'license_number' => 'SY-'.random_int(1000, 9999),
            'about' => 'طب الحيوانات الأليفة، لقاحات وجراحة عامة.',
            'phone' => '+96394400'.random_int(1000, 9999),
            'experience_years' => 8,
            'status' => ReviewStatus::Approved,
            ...$this->place($governorate),
        ])->refresh();
    }

    /** @param array<string, mixed> $more */
    private function pet(User $owner, string $name, string $species, string $gender, string $birthDate, string $photo, string $breed, array $more = []): Pet
    {
        $speciesId = Species::query()->where('key', $species)->sole()->id;

        return $this->registerPet->handle($owner, [
            'name' => $name, 'species_id' => $speciesId, 'gender' => $gender, 'birth_date' => $birthDate, 'is_public' => true,
            'breed_id' => Breed::query()->where('species_id', $speciesId)->where('slug', $breed)->sole()->id,
            'photo_id' => $this->photo($photo, MediaCollection::Pet, $owner),
            'governorate_id' => $owner->governorate_id, 'city_id' => $owner->city_id,
            ...$more,
        ]);
    }

    private function photo(string $file, MediaCollection $collection, User $owner): string
    {
        $path = __DIR__."/demo/{$file}.webp";

        return $this->storeUpload->handle(new UploadedFile($path, "{$file}.webp", 'image/webp', test: true), $collection, $owner->id)->id;
    }

    /** @return array<string, mixed> */
    private function place(string $governorate): array
    {
        $city = City::query()->join('governorates', 'governorates.id', '=', 'cities.governorate_id')
            ->where('governorates.name->ar', $governorate)->orderBy('cities.sort')->select('cities.*')->firstOrFail();

        return ['governorate_id' => $city->governorate_id, 'city_id' => $city->id, 'location' => $city->location];
    }

    private function health(Pet $pet, User $owner, VetProfile $vet): void
    {
        $vet->load(['user', 'memberships.organization']);
        $vaccines = Protocol::query()->where('species_id', $pet->species_id)->where('kind', 'vaccine')->orderBy('id')->get();

        foreach ($vaccines as $index => $protocol) {
            $this->saveRecord->byVet($pet, $vet, [
                'kind' => 'vaccine', 'title' => $protocol->name->in('ar'), 'protocol_id' => $protocol->id,
                'recorded_on' => today()->subDays(355 - $index * 60)->toDateString(), 'weight_kg' => 3.6 + $index * 0.2,
            ]);
        }
        $this->saveRecord->byOwner($pet, $owner, [
            'kind' => 'weight', 'title' => 'وزن', 'weight_kg' => 4.1, 'recorded_on' => today()->subDays(9)->toDateString(),
        ]);
    }

    private function organizations(User $manager, User $owner): void
    {
        $services = Service::query()->limit(3)->pluck('id')->all();
        $rows = [
            ['clinic', 'عيادة الشام البيطرية', 'دمشق', true], ['shelter', 'مأوى الرفق', 'حمص', false],
            ['charity', 'جمعية حماية الحيوان', 'حلب', false], ['store', 'متجر أليف', 'اللاذقية', false],
        ];
        foreach ($rows as [$kind, $name, $governorate, $emergency]) {
            $this->createOrganization->handle($manager, [
                'kind' => $kind, 'name' => $name, 'phone' => '+96311'.random_int(1000000, 9999999), 'license_number' => 'L-'.random_int(100, 999),
                'about' => 'نخدم أصحاب الحيوانات الأليفة في المنطقة كل أيام الأسبوع.', 'services' => $services, 'is_emergency' => $emergency,
                ...$this->place($governorate),
            ])->update(['status' => ReviewStatus::Approved]);
        }
        $this->createOrganization->handle($owner, [
            'kind' => 'grooming', 'name' => 'صالون وبر', 'phone' => '+963944111222', ...$this->place('طرطوس'),
        ]);

        $shelter = DB::table('organizations')->where('kind', 'shelter')->value('id');
        foreach ([['مشمش', 'cat', 'female', 'catface', 'mixed-breed'], ['بندق', 'dog', 'male', 'dogface', 'mixed-breed']] as [$name, $species, $gender, $photo, $breed]) {
            $this->pet($manager, $name, $species, $gender, '2024-03-01', $photo, $breed, ['organization_id' => $shelter])->update(['status' => PetStatus::ForAdoption]);
        }
    }

    private function community(User $sarah, User $omar, Pet $luna, Pet $simba): void
    {
        $group = Group::query()->create([
            'created_by' => $omar->id, 'name' => 'محبو قطط دمشق', 'slug' => 'damascus-cats', 'about' => 'صور ونصائح ومواعيد لقاء.', 'species_id' => $luna->species_id,
        ])->refresh();
        foreach ([$sarah, $omar] as $user) {
            $this->toggle->handle('group_members', ['group_id' => $group->id, 'user_id' => $user->id], $group, 'members_count');
        }

        $this->publish->handle($omar, ['body' => 'سيمبا قرر أن يشرف على العمل اليوم من فوق الطاولة.', 'pet_ids' => [$simba->id], 'attachments' => [$this->photo('cat', MediaCollection::Post, $omar)]]);
        $post = $this->publish->handle($sarah, ['body' => 'أول زيارة لقاح للونا مرت بهدوء. شكراً للدكتورة هالة.', 'pet_ids' => [$luna->id], 'group_id' => $group->id]);
        $this->toggle->handle('post_reactions', ['post_id' => $post->id, 'user_id' => $omar->id], $post, 'reactions_count');
    }
}
