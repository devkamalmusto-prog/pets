<?php

declare(strict_types=1);

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Chat\Application\Conversations;
use Modules\Chat\Application\SendMessage;
use Modules\Chat\Domain\Conversation;
use Modules\Chat\Domain\Sticker;
use Modules\Chat\Domain\StickerPack;
use Modules\Clinic\Application\BookVisit;
use Modules\Clinic\Application\WriteBill;
use Modules\Clinic\Domain\Booking;
use Modules\Clinic\Domain\BookingStatus;
use Modules\Clinic\Domain\Offer;
use Modules\Clinic\Domain\Practice;
use Modules\Community\Application\PublishPost;
use Modules\Community\Application\Toggle;
use Modules\Community\Application\ToggleFollow;
use Modules\Community\Domain\Post;
use Modules\Directory\Domain\MemberRole;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\VetProfile;
use Modules\Directory\Domain\WorkAbility;
use Modules\Health\Application\SaveRecord;
use Modules\Hosting\Application\ArrangeStay;
use Modules\Hosting\Domain\HostProfile;
use Modules\Identity\Domain\User;
use Modules\Lineage\Application\RecordMating;
use Modules\Lineage\Application\RegisterLitter;
use Modules\Pets\Domain\Pet;
use Modules\Ratings\Application\RateSubject;

/** A few weeks of life in the made-up neighbourhood: a clinic at work, conversations, stays, matings and posts. Called by DemoSeeder. */
final class DemoLifeSeeder extends Seeder
{
    private const array WEEK = ['sat', 'sun', 'mon', 'tue', 'wed', 'thu'];

    public function __construct(
        private readonly BookVisit $bookings,
        private readonly WriteBill $bills,
        private readonly RateSubject $rate,
        private readonly Conversations $conversations,
        private readonly SendMessage $send,
        private readonly PublishPost $publish,
        private readonly Toggle $toggle,
        private readonly ToggleFollow $follow,
        private readonly ArrangeStay $stays,
        private readonly RecordMating $matings,
        private readonly RegisterLitter $births,
        private readonly SaveRecord $records,
    ) {}

    public function run(): void
    {
        [$sarah, $omar, $hala] = array_map(static fn (string $login): User => User::query()->where('slug', $login)->sole(), ['owner', 'omar', 'vet']);
        [$luna, $rex, $simba, $loki] = array_map(static fn (string $name): Pet => Pet::query()->where('name', $name)->with(['owner', 'species'])->sole(), ['لونا', 'ريكس', 'سيمبا', 'لوكي']);

        $place = Organization::query()->where('kind', 'clinic')->sole();
        $clinic = $this->clinic($place, $hala);
        $this->visits($clinic, $place, $sarah, $omar, $luna, $simba, $loki);
        $this->chats($sarah, $omar, $hala, $place);
        $this->community($sarah, $omar, $hala, $luna, $simba, $loki);
        $this->hosts($sarah, $omar, $rex, $loki);
        $this->family($sarah, $omar, $luna, $simba);
    }

    private function clinic(Organization $place, User $hala): Practice
    {
        $doctor = VetProfile::query()->where('user_id', $hala->id)->sole();
        $place->members()->create(['user_id' => $hala->id, 'role' => MemberRole::Vet, 'abilities' => array_column(WorkAbility::cases(), 'value'), 'accepted_at' => now()]);
        $practice = Practice::query()->create([
            'organization_id' => $place->id, 'is_open' => true, 'confirms_itself' => false, 'slot_minutes' => 30, 'capacity' => 2, 'days_ahead' => 45, 'notice_hours' => 2,
            'hours' => array_fill_keys(self::WEEK, ['open' => '09:00', 'close' => '17:00']), 'days_off' => [], 'note' => 'أحضر دفتر اللقاحات، والقطط في صندوق آمن.',
        ]);
        foreach ([['كشف عام', 'visit', 30, 75000], ['لقاح سنوي', 'vaccine', 15, 120000], ['تحليل دم', 'lab', 20, 90000], ['تعقيم', 'surgery', 90, 650000]] as [$name, $kind, $minutes, $price]) {
            $practice->offers()->create(['name' => $name, 'kind' => $kind, 'minutes' => $minutes, 'price_syp' => $price, 'is_active' => true]);
        }
        Practice::query()->create([
            'vet_profile_id' => $doctor->id, 'is_open' => true, 'confirms_itself' => true, 'slot_minutes' => 30, 'capacity' => 1, 'days_ahead' => 30, 'notice_hours' => 4,
            'hours' => array_fill_keys(self::WEEK, ['open' => '18:00', 'close' => '21:00']), 'days_off' => [], 'note' => 'زيارات منزلية داخل المدينة.',
        ])->offers()->create(['name' => 'زيارة منزلية', 'kind' => 'visit', 'minutes' => 60, 'price_syp' => 150000, 'is_active' => true]);

        return $practice->refresh();
    }

    private function visits(Practice $practice, Organization $place, User $sarah, User $omar, Pet $luna, Pet $simba, Pet $loki): void
    {
        $offers = $practice->offers()->orderBy('id')->get();
        $day = $this->workday(CarbonImmutable::tomorrow());

        $first = $this->past($practice, $offers[0], $luna, 12, 10);
        $this->records->byVet($luna, VetProfile::query()->where('slug', 'dr-vet')->with(['user', 'memberships.organization'])->sole(), [
            'kind' => 'visit', 'title' => 'التهاب أذن خارجية', 'recorded_on' => today()->subDays(12)->toDateString(), 'next_due_on' => today()->addDays(9)->toDateString(), 'weight_kg' => 4.1,
            'visit_reason' => 'حك متكرر للأذن اليمنى', 'symptoms' => 'احمرار وإفراز بني', 'diagnosis' => 'التهاب أذن خارجية بسيط سببه الفطريات',
            'advice' => 'أبقِ الأذن جافة، ولا تستعمل أعواد القطن. راجعنا إن عاد الحك قبل موعد المراجعة.',
            'prescriptions' => [
                ['name' => 'قطرة أذن مضادة للفطريات', 'dose' => '3 نقاط', 'times_per_day' => 2, 'days' => 10, 'how' => 'بعد تنظيف الأذن بقطعة شاش'],
                ['name' => 'محلول تنظيف الأذن', 'dose' => 'مرة قبل النوم', 'days' => 14, 'how' => 'امسح الجزء الظاهر فقط'],
            ],
        ]);
        $bill = $this->bills->open($practice, $first, ['client_name' => $sarah->name, 'lines' => [['title' => 'كشف عام', 'quantity' => 1, 'price' => 75000], ['title' => 'قطرة أذن', 'quantity' => 1, 'price' => 38000]], 'discount' => 3000]);
        $this->bills->take($bill, 110000, 'cash');
        $this->rate->handle($sarah, $place, $first, 5, 'استقبال لطيف وشرح واضح، ولونا لم تخف.');

        $second = $this->past($practice, $offers[1], $simba, 5, 12);
        $this->bills->take($this->bills->open($practice, $second, ['client_name' => $omar->name, 'lines' => [['title' => 'لقاح سنوي', 'quantity' => 1, 'price' => 120000]]]), 50000, 'transfer');
        $this->rate->handle($omar, $place, $second, 4, 'خدمة جيدة والانتظار قصير.');

        $this->bookings->ask($sarah, $luna, $practice, ['offer_id' => $offers[1]->id, 'starts_at' => $day->setTime(10, 0)->toIso8601String(), 'shares_file' => true, 'notes' => 'تخاف من الأصوات العالية.']);
        $waiting = $this->bookings->ask($omar, $loki, $practice, ['offer_id' => $offers[0]->id, 'starts_at' => $day->setTime(11, 30)->toIso8601String(), 'shares_file' => false]);
        $this->bookings->step($waiting, BookingStatus::Confirmed, 'أهلاً بكم، موقف السيارات خلف البناء.');
        $this->bookings->write($practice, null, ['guest_name' => 'أبو سامر', 'guest_phone' => '+963933000111', 'guest_pet' => 'بيسو', 'starts_at' => $day->setTime(12, 0)->toIso8601String(), 'offer_id' => $offers[2]->id]);
        $today = $this->bookings->write($practice, $simba, ['starts_at' => now()->setTime(13, 0)->toIso8601String(), 'offer_id' => $offers[0]->id]);
        $this->bookings->step($today, BookingStatus::Arrived, null);
    }

    /** A visit that already happened. */
    private function past(Practice $practice, Offer $offer, Pet $pet, int $daysAgo, int $hour): Booking
    {
        $start = CarbonImmutable::today()->subDays($daysAgo)->setTime($hour, 0);

        return $practice->bookings()->create([
            'pet_id' => $pet->id, 'client_id' => $pet->owner_id, 'offer_id' => $offer->id, 'kind' => $offer->kind, 'title' => $offer->name, 'price_syp' => $offer->price_syp,
            'starts_at' => $start, 'ends_at' => $start->addMinutes($offer->minutes), 'status' => BookingStatus::Done,
        ])->refresh();
    }

    private function workday(CarbonImmutable $day): CarbonImmutable
    {
        return $day->isFriday() ? $day->addDay() : $day;
    }

    private function chats(User $sarah, User $omar, User $hala, Organization $clinic): void
    {
        $friends = $this->conversations->withPerson($sarah, $omar);
        $this->say($friends, [[$sarah, 'مرحباً عمر، كيف حال سيمبا بعد اللقاح؟'], [$omar, 'بخير والحمد لله، نام طوال النهار.'], [$omar, null, 'cat'], [$sarah, 'سلم عليه من لونا. موعد النزهة ثابت؟'], [$omar, 'نعم، يوم اللقاء في الحديقة العامة.']]);

        $care = $this->conversations->withPlace($sarah, $clinic);
        $this->say($care, [[$sarah, 'السلام عليكم، هل يلزم صيام لونا قبل اللقاح؟'], [$hala, 'وعليكم السلام. لا يلزم، فقط أحضريها في صندوقها.'], [$sarah, null, 'cat'], [$sarah, 'شكراً دكتورة، نراكم في الموعد.']]);
    }

    /** @param list<array{0: User, 1: string|null, 2?: string}> $lines */
    private function say(Conversation $conversation, array $lines): void
    {
        foreach ($lines as $line) {
            $sticker = isset($line[2]) ? Sticker::query()->whereIn('pack_id', StickerPack::query()->where('name->en', 'ilike', "{$line[2]}%")->select('id'))->orderBy('id')->value('id') : null;
            $this->send->handle($line[0], $this->conversations->side($line[0], $conversation->id), ['key' => (string) Str::uuid(), 'body' => $line[1], 'sticker_id' => $sticker]);
        }
    }

    private function community(User $sarah, User $omar, User $hala, Pet $luna, Pet $simba, Pet $loki): void
    {
        foreach ([[$sarah, $omar], [$omar, $sarah], [$sarah, $hala], [$omar, $hala], [$hala, $sarah]] as [$me, $other]) {
            $this->follow->handle($me, 'user', $other);
        }
        $this->follow->handle($omar, 'pet', $luna);
        $this->follow->handle($sarah, 'pet', $simba);

        $lines = [
            [$hala, 'نصيحة اليوم: بدّل ماء الشرب مرتين يومياً في الصيف، وابعد الوعاء عن الشمس. #نصائح_بيطرية #صيف', [], 34],
            [$omar, 'لوكي تعلّم الجلوس بعد أسبوع من التدريب بالمكافآت. #تدريب #كلاب', [$loki], 22],
            [$sarah, 'لونا وجدت مكانها المفضل في الشرفة. #قطط #صباح_الخير', [$luna], 9],
            [$hala, 'علامات تستدعي زيارة الطبيب فوراً: امتناع عن الطعام أكثر من يوم، قيء متكرر، أو خمول غير معتاد. #نصائح_بيطرية', [], 4],
        ];
        $people = [$sarah, $omar, $hala];
        foreach ($lines as $index => [$author, $body, $pets, $hours]) {
            $post = $this->publish->handle($author, ['body' => $body, 'pet_ids' => array_map(static fn (Pet $pet): string => $pet->id, $pets)]);
            Post::query()->whereKey($post->id)->update(['created_at' => now()->subHours($hours)]);
            foreach (array_slice($people, 0, 1 + $index % 3) as $fan) {
                if ($fan->isNot($author)) {
                    $this->toggle->handle('post_reactions', ['post_id' => $post->id, 'user_id' => $fan->id], $post, 'reactions_count');
                }
            }
        }
    }

    private function hosts(User $sarah, User $omar, Pet $rex, Pet $loki): void
    {
        $host = HostProfile::query()->create([
            'user_id' => $omar->id, 'is_open' => true, 'about' => 'بيت بحديقة مسيّجة، وعندي خبرة مع الكلاب الكبيرة وإعطاء الأدوية في مواعيدها.', 'species' => [], 'comforts' => ['garden', 'gives_medicine', 'picks_up'],
            'max_pets' => 2, 'price_per_day' => 25000, 'governorate_id' => $omar->governorate_id, 'city_id' => $omar->city_id, 'location' => $omar->location,
        ])->refresh();
        HostProfile::query()->create([
            'user_id' => $sarah->id, 'is_open' => true, 'about' => 'أستقبل القطط الهادئة، والمكان دافئ وبعيد عن الضجيج.', 'species' => [], 'comforts' => ['always_home', 'no_children'],
            'max_pets' => 1, 'price_per_day' => null, 'governorate_id' => $sarah->governorate_id, 'city_id' => $sarah->city_id, 'location' => $sarah->location,
        ]);
        $this->stays->ask($sarah, $rex, $host->load('user'), ['starts_on' => today()->addDays(10)->toDateString(), 'ends_on' => today()->addDays(14)->toDateString(), 'message' => 'سنسافر خمسة أيام، وريكس يحب المشي مساءً.']);
        $this->stays->ask($omar, $loki, null, ['starts_on' => today()->addDays(20)->toDateString(), 'ends_on' => today()->addDays(23)->toDateString(), 'message' => 'أبحث عن بيت هادئ للوكي ثلاثة أيام.', 'price_per_day' => 20000, 'governorate_id' => $omar->governorate_id]);
    }

    private function family(User $sarah, User $omar, Pet $luna, Pet $simba): void
    {
        $mating = $this->matings->ask($sarah, $luna, $simba, ['met_on' => today()->subDays(190)->toDateString(), 'note' => 'اللقاء الأول في بيت عمر.'], 'mate_code');
        $this->matings->answer($mating->load(['male', 'female', 'requester']), true);
        $this->births->handle($sarah, $luna, ['mating_id' => $mating->id, 'born_on' => today()->subDays(125)->toDateString(), 'newborns' => [['name' => 'قمر', 'gender' => 'female'], ['name' => 'سكر', 'gender' => 'male']]]);
        $simba->update(['seeks_mate' => true]);
    }
}
