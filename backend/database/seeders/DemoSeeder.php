<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Community\Application\PublishPost;
use Modules\Community\Application\Toggle;
use Modules\Community\Domain\Group;
use Modules\Directory\Application\CreateOrganization;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Directory\Domain\Service;
use Modules\Directory\Domain\Specialty;
use Modules\Directory\Domain\VetProfile;
use Modules\Emergency\Application\ReportLost;
use Modules\Geo\Domain\City;
use Modules\Health\Application\SaveRecord;
use Modules\Health\Domain\Protocol;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Media\Application\StoreUpload;
use Modules\Media\Domain\MediaCollection;
use Modules\Pets\Application\RegisterPet;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetStatus;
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
    ) {}

    public function run(ReportLost $reportLost): void
    {
        if (app()->isProduction() || User::query()->where('email', 'owner@pety.test')->exists()) {
            throw new RuntimeException('The demo data belongs to an empty development database.');
        }

        $this->person('مدير المنصة', 'admin', Role::ADMIN, 'دمشق');
        $this->person('مشرف المجتمع', 'moderator', Role::MODERATOR, 'حمص');
        $sarah = $this->person('سارة الأحمد', 'owner', Role::OWNER, 'دمشق');
        $omar = $this->person('عمر حداد', 'omar', Role::OWNER, 'حلب');
        $manager = $this->person('رنا منصور', 'org', Role::OWNER, 'دمشق');
        $hala = $this->vet('هالة نصر', 'vet', 'دمشق');
        $this->vet('كريم سلوم', 'vet2', 'اللاذقية');

        $luna = $this->pet($sarah, 'لونا', 'cat', 'female', '2022-04-10', 'catface', ['color' => 'أبيض ورمادي', 'temperament' => 'هادئة وتحب الأطفال', 'weight_kg' => 4.1]);
        $rex = $this->pet($sarah, 'ريكس', 'dog', 'male', '2020-09-01', 'dogface', ['color' => 'بني ذهبي', 'allergies' => 'الدجاج', 'emergency_instructions' => 'ودود. نادِه باسمه بهدوء.', 'weight_kg' => 24]);
        $simba = $this->pet($omar, 'سيمبا', 'cat', 'male', '2021-01-15', 'cat');
        $this->pet($omar, 'لوكي', 'dog', 'male', '2023-06-20', 'dog');

        $this->health($luna, $sarah, $hala);
        $this->organizations($manager, $sarah);

        $reportLost->open($rex, $sarah, [
            ...$this->place('دمشق'), 'last_seen_at' => now()->subHours(5), 'notes' => 'يرتدي طوقاً بنفسجياً.', 'reward' => 'مكافأة لمن يجده',
        ]);
        $this->community($sarah, $omar, $luna, $simba);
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
    private function pet(User $owner, string $name, string $species, string $gender, string $birthDate, string $photo, array $more = []): Pet
    {
        $speciesId = Species::query()->where('key', $species)->sole()->id;

        return $this->registerPet->handle($owner, [
            'name' => $name, 'species_id' => $speciesId, 'gender' => $gender, 'birth_date' => $birthDate, 'is_public' => true,
            'breed_id' => Breed::query()->where('species_id', $speciesId)->firstOrFail()->id,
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
        foreach ([['مشمش', 'cat', 'female', 'catface'], ['بندق', 'dog', 'male', 'dogface']] as [$name, $species, $gender, $photo]) {
            $this->pet($manager, $name, $species, $gender, '2024-03-01', $photo, ['organization_id' => $shelter])->update(['status' => PetStatus::ForAdoption]);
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
