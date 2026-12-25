<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Modules\Billing\Domain\Plan;
use Modules\Billing\Domain\Subscription;
use Modules\Billing\Domain\SubscriptionStatus;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Directory\Domain\VetProfile;
use Modules\Geo\Domain\City;
use Modules\Geo\Domain\Governorate;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Taxonomy\Domain\Species;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

function signedIn(string $role = Role::OWNER, array $with = []): User
{
    $user = User::factory()->role($role)->create($with)->refresh();
    Sanctum::actingAs($user);

    return $user;
}

function actAs(User $user): User
{
    Sanctum::actingAs($user->fresh());

    return $user;
}

function pet(User $owner, array $with = []): Pet
{
    return Pet::factory()->create(['owner_id' => $owner->id, ...$with]);
}

function vet(): User
{
    $user = User::factory()->role(Role::VET)->create();
    VetProfile::query()->create([
        'user_id' => $user->id, 'slug' => 'vet-'.$user->slug, 'license_number' => 'V-'.random_int(1000, 9999), 'status' => ReviewStatus::Approved, 'phone' => '+963944000111',
    ]);

    return $user;
}

/** Gives a person a paid plan with room for every pet. */
function subscribed(User $user): User
{
    Subscription::query()->create([
        'user_id' => $user->id, 'plan_id' => Plan::query()->where('price_usd', '>', 0)->firstOrFail()->id, 'months' => 1,
        'status' => SubscriptionStatus::Active, 'starts_on' => today(), 'ends_on' => today()->addMonth(),
    ]);

    return $user;
}

function species(string $key): string
{
    return Species::query()->where('key', $key)->sole()->id;
}

/** @return array<string, mixed> an address with a pin, in the first city of a governorate */
function place(string $governorate = 'دمشق'): array
{
    $city = City::query()->where('governorate_id', Governorate::query()->where('name->ar', $governorate)->sole()->id)->firstOrFail();

    return ['governorate_id' => $city->governorate_id, 'city_id' => $city->id, 'location' => ['lat' => 33.5138, 'lng' => 36.2765]];
}

function photo(string $name = 'pet.jpg'): UploadedFile
{
    return UploadedFile::fake()->image($name, 900, 700);
}

/** The headers a form sends to have one field checked while the person types. */
function liveCheck(string $method, string $url, array $data, string $field): TestResponse
{
    return test()->json($method, $url, $data, ['Precognition' => 'true', 'Precognition-Validate-Only' => $field]);
}
