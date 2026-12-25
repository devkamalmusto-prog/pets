<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Clinic\Domain\Booking;
use Modules\Directory\Domain\MemberRole;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\OrganizationKind;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Directory\Domain\WorkAbility;
use Modules\Health\Domain\Appointment;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;

const WEEK = ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'];

/** Opens a desk for a vet, every day from nine to twelve. */
function openDesk(User $vet, array $with = []): string
{
    actAs($vet);
    $id = test()->getJson('/api/v1/desk')->assertOk()->json('data.0.id');
    test()->putJson("/api/v1/desk/{$id}", deskSettings($with))->assertOk()->assertJsonPath('data.is_open', true);

    return $id;
}

function deskSettings(array $with = []): array
{
    return [
        'is_open' => true, 'confirms_itself' => false, 'slot_minutes' => 30, 'capacity' => 1, 'days_ahead' => 30, 'notice_hours' => 0,
        'hours' => array_fill_keys(WEEK, ['open' => '09:00', 'close' => '12:00']), 'days_off' => [], ...$with,
    ];
}

function clinic(User $manager): Organization
{
    $place = Organization::query()->create(['created_by' => $manager->id, 'kind' => OrganizationKind::Clinic, 'name' => 'عيادة الرفق', 'slug' => 'rifq', 'status' => ReviewStatus::Approved]);
    $place->branches()->create([...place(), 'location' => null, 'is_main' => true]);
    $place->members()->create(['user_id' => $manager->id, 'role' => MemberRole::Manager, 'accepted_at' => now()]);

    return $place;
}

function tomorrowAt(string $time): string
{
    return CarbonImmutable::parse("tomorrow {$time}")->toIso8601String();
}

it('takes a booking from request to rating, and the pet calendar follows', function (): void {
    $vet = vet();
    $desk = openDesk($vet);
    $offer = $this->postJson("/api/v1/desk/{$desk}/offers", ['name' => 'فحص عام', 'kind' => 'visit', 'minutes' => 60, 'price_syp' => 50000, 'is_active' => true])->assertCreated()->json('data.id');

    $owner = signedIn();
    $pet = pet($owner);
    $day = CarbonImmutable::tomorrow()->toDateString();
    $times = $this->getJson("/api/v1/public/practices/{$desk}/times?from={$day}&days=1&offer_id={$offer}")->assertOk()->json("data.{$day}");
    expect($times)->toHaveCount(5)->and($times[0])->toBe(tomorrowAt('09:00'));

    $ask = ['practice_id' => $desk, 'pet_id' => $pet->id, 'offer_id' => $offer, 'starts_at' => $times[0], 'shares_file' => true];
    $booking = $this->postJson('/api/v1/owner/bookings', $ask)->assertCreated()->assertJsonPath('data.status', 'requested')->assertJsonPath('data.price_syp', 50000)->json('data.id');
    $this->postJson('/api/v1/owner/bookings', $ask)->assertStatus(422)->assertJsonValidationErrors('starts_at');
    expect($vet->notifications()->first()->data['key'])->toBe('clinic::notifications.asked')->and(Appointment::query()->count())->toBe(0);

    actAs($vet);
    $this->getJson("/api/v1/desk/{$desk}/day?date={$day}")->assertOk()->assertJsonPath('data.waiting', 1)->assertJsonPath('data.bookings.0.pet.name', $pet->name)->assertJsonPath('data.opens', '09:00');
    $this->postJson("/api/v1/desk/{$desk}/bookings/{$booking}/step", ['status' => 'done'])->assertStatus(409);
    $this->postJson("/api/v1/desk/{$desk}/bookings/{$booking}/step", ['status' => 'confirmed'])->assertOk();
    expect($owner->notifications()->first()->data['key'])->toBe('clinic::notifications.confirmed')
        ->and(Appointment::query()->sole())->booking_id->toBe($booking)->place->toBe($vet->name);

    $this->travelTo(CarbonImmutable::parse('tomorrow 08:50'));
    $this->postJson("/api/v1/desk/{$desk}/bookings/{$booking}/file")->assertCreated();
    $this->getJson("/api/v1/vet/pets/{$pet->id}")->assertOk();
    $this->postJson("/api/v1/desk/{$desk}/bookings/{$booking}/step", ['status' => 'arrived'])->assertOk();
    $this->postJson("/api/v1/desk/{$desk}/bookings/{$booking}/step", ['status' => 'done'])->assertOk();
    $this->getJson("/api/v1/desk/{$desk}/patients")->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/desk/{$desk}/patients/{$pet->id}")->assertOk()->assertJsonPath('data.client.id', $owner->id)->assertJsonCount(1, 'data.bookings');

    actAs($owner);
    $this->putJson("/api/v1/owner/bookings/{$booking}/rating", ['stars' => 4, 'words' => 'لطيف مع القطط'])->assertOk();
    $this->putJson("/api/v1/owner/bookings/{$booking}/rating", ['stars' => 5])->assertOk();
    expect(DB::table('vet_profiles')->where('user_id', $vet->id)->first())->rating_sum->toBe(5)->ratings_count->toBe(1)
        ->and(Appointment::query()->sole()->status->value)->toBe('done');
});

it('keeps two people from taking one minute, and lets a cancelled time go', function (): void {
    $vet = vet();
    $desk = openDesk($vet, ['confirms_itself' => true]);
    $first = signedIn();
    $pet = pet($first);
    $ask = ['practice_id' => $desk, 'pet_id' => $pet->id, 'starts_at' => tomorrowAt('10:00'), 'shares_file' => false];
    $id = $this->postJson('/api/v1/owner/bookings', $ask)->assertCreated()->assertJsonPath('data.status', 'confirmed')->json('data.id');

    $second = signedIn();
    $other = ['practice_id' => $desk, 'pet_id' => pet($second)->id, 'starts_at' => tomorrowAt('10:00'), 'shares_file' => false];
    $this->postJson('/api/v1/owner/bookings', $other)->assertStatus(422);
    $this->getJson("/api/v1/owner/bookings/{$id}")->assertNotFound();

    // Striking the visit from the pet's own calendar frees the time and tells the clinic.
    actAs($first);
    $this->postJson("/api/v1/owner/pets/{$pet->id}/appointments/".Appointment::query()->sole()->id.'/close', ['status' => 'cancelled'])->assertOk();
    expect(Booking::query()->find($id)->status->value)->toBe('cancelled')
        ->and($vet->notifications()->pluck('data')->pluck('key'))->toContain('clinic::notifications.cancelled_by_client');
    actAs($second);
    $this->postJson('/api/v1/owner/bookings', $other)->assertCreated();
});

it('offers no times on days off, after hours or when the desk is closed', function (): void {
    $vet = vet();
    $day = CarbonImmutable::tomorrow()->toDateString();
    $desk = openDesk($vet, ['days_off' => [$day]]);
    $this->getJson("/api/v1/public/practices/{$desk}/times?from={$day}&days=2")->assertOk()->assertJsonPath("data.{$day}", []);
    $owner = signedIn();
    $ask = fn (string $at): array => ['practice_id' => $desk, 'pet_id' => pet($owner)->id, 'starts_at' => $at, 'shares_file' => false];
    $this->postJson('/api/v1/owner/bookings', $ask(tomorrowAt('10:00')))->assertStatus(422);
    $this->postJson('/api/v1/owner/bookings', $ask(CarbonImmutable::parse('tomorrow 13:00')->addDay()->toIso8601String()))->assertStatus(422);

    actAs($vet);
    $this->putJson("/api/v1/desk/{$desk}", deskSettings(['is_open' => false]))->assertOk();
    actAs($owner);
    $this->postJson('/api/v1/owner/bookings', $ask(CarbonImmutable::parse('tomorrow 10:00')->addDay()->toIso8601String()))->assertStatus(409);
});

it('lets a manager decide what each person of the clinic may do', function (): void {
    $manager = User::factory()->role(Role::OWNER)->create();
    $place = clinic($manager);
    $clerk = User::factory()->role(Role::OWNER)->create();
    $member = $place->members()->create(['user_id' => $clerk->id, 'role' => MemberRole::Staff, 'accepted_at' => now()]);

    actAs($clerk);
    $desk = $this->getJson('/api/v1/desk')->assertOk()->assertJsonPath('data.0.abilities', ['desk', 'chat'])->json('data.0.id');
    $this->getJson("/api/v1/desk/{$desk}/day")->assertOk();
    $this->getJson("/api/v1/desk/{$desk}/bills")->assertForbidden();
    $this->putJson("/api/v1/desk/{$desk}", deskSettings())->assertForbidden();

    actAs($manager);
    $this->putJson("/api/v1/org/{$place->id}/members/{$member->id}", ['role' => 'staff', 'abilities' => [WorkAbility::Bills->value]])->assertOk();
    $self = $place->members()->where('user_id', $manager->id)->sole();
    $this->putJson("/api/v1/org/{$place->id}/members/{$self->id}", ['role' => 'staff'])->assertStatus(409);
    actAs($clerk);
    $this->getJson("/api/v1/desk/{$desk}/bills")->assertOk();
    $this->getJson("/api/v1/desk/{$desk}/day")->assertForbidden();

    signedIn();
    $this->getJson("/api/v1/desk/{$desk}")->assertNotFound();
});

it('bills a visit at the desk and counts the money', function (): void {
    $manager = User::factory()->role(Role::OWNER)->create();
    clinic($manager);
    actAs($manager);
    $desk = $this->getJson('/api/v1/desk')->json('data.0.id');
    $owner = User::factory()->role(Role::OWNER)->create();
    $pet = pet($owner);
    $booking = $this->postJson("/api/v1/desk/{$desk}/bookings", ['pet_code' => $pet->qr->code, 'starts_at' => tomorrowAt('09:00')])->assertCreated()->assertJsonPath('data.status', 'confirmed')->json('data.id');
    $this->postJson("/api/v1/desk/{$desk}/bookings", ['guest_name' => 'أبو كرم', 'guest_phone' => '0944123456', 'guest_pet' => 'بسة', 'starts_at' => tomorrowAt('09:30')])->assertCreated();
    $this->getJson("/api/v1/desk/{$desk}/bookings?q=".urlencode('كرم'))->assertOk()->assertJsonCount(1, 'data');

    $lines = ['booking_id' => $booking, 'client_name' => $owner->name, 'lines' => [['title' => 'فحص', 'quantity' => 1, 'price' => 40000], ['title' => 'لقاح', 'quantity' => 2, 'price' => 15000]], 'discount' => 5000];
    $bill = $this->postJson("/api/v1/desk/{$desk}/bills", $lines)->assertCreated()->assertJsonPath('data.total', 65000)->assertJsonPath('data.number', 1)->json('data.id');
    $this->postJson("/api/v1/desk/{$desk}/bills/{$bill}/receipts", ['amount' => 70000, 'method' => 'cash'])->assertStatus(422);
    $this->postJson("/api/v1/desk/{$desk}/bills/{$bill}/receipts", ['amount' => 25000, 'method' => 'cash'])->assertOk()->assertJsonPath('data.state', 'part');
    $this->putJson("/api/v1/desk/{$desk}/bills/{$bill}", $lines)->assertStatus(409);
    $this->getJson("/api/v1/desk/{$desk}/report")->assertOk()->assertJsonPath('data.received', 25000)->assertJsonPath('data.owed', 40000);

    actAs($owner);
    $this->getJson('/api/v1/owner/bills')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/owner/bills/{$bill}")->assertOk()->assertJsonPath('data.receipts.0.amount', 25000);
    signedIn();
    $this->getJson("/api/v1/owner/bills/{$bill}")->assertNotFound();
});

it('lets the rated answer and the team take a rating away', function (): void {
    $vet = vet();
    $desk = openDesk($vet);
    $owner = signedIn();
    $booking = Booking::query()->create(['practice_id' => $desk, 'client_id' => $owner->id, 'pet_id' => pet($owner)->id, 'kind' => 'visit', 'title' => 'زيارة', 'starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addHour(), 'status' => 'done']);
    $rating = $this->putJson("/api/v1/owner/bookings/{$booking->id}/rating", ['stars' => 1, 'words' => 'كلام مسيء'])->assertOk()->json('data.id');
    $this->postJson("/api/v1/ratings/{$rating}/reply", ['reply' => 'x'])->assertForbidden();
    actAs($vet);
    $this->postJson("/api/v1/ratings/{$rating}/reply", ['reply' => 'نعتذر منك'])->assertOk();
    $profile = DB::table('vet_profiles')->where('user_id', $vet->id);
    $this->getJson('/api/v1/public/ratings/vet/'.$profile->value('id'))->assertOk()->assertJsonPath('data.0.reply', 'نعتذر منك');

    signedIn(Role::ADMIN);
    $this->deleteJson("/api/v1/admin/ratings/{$rating}")->assertOk();
    expect($profile->value('ratings_count'))->toBe(0);
    $this->postJson("/api/v1/admin/ratings/{$rating}/restore")->assertOk();
    expect($profile->value('rating_sum'))->toBe(1);
});
