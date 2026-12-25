<?php

declare(strict_types=1);

use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;

/** Opens the pet's file for a vet, the way it happens in a clinic. */
function openVisit(User $owner, Pet $pet, User $vet): void
{
    actAs($owner);
    $pin = test()->postJson("/api/v1/owner/pets/{$pet->id}/vet-pin")->json('data.pin');
    actAs($vet);
    test()->postJson('/api/v1/vet/access-pet', ['code' => $pet->qr->code, 'pin' => $pin])->assertCreated();
}

function booking(array $with = []): array
{
    return ['kind' => 'visit', 'title' => 'مراجعة الجرح', 'starts_at' => now()->addDays(3)->toIso8601String(), ...$with];
}

it('lets the owner book a visit, move it, and close it with the record of that day', function (): void {
    $pet = pet(signedIn());
    $url = "/api/v1/owner/pets/{$pet->id}";
    $this->postJson("{$url}/appointments", booking(['starts_at' => now()->subDay()->toIso8601String()]))->assertUnprocessable();
    $id = $this->postJson("{$url}/appointments", booking())->assertCreated()->assertJsonPath('data.by_vet', null)->json('data.id');
    $this->putJson("{$url}/appointments/{$id}", booking(['title' => 'فحص']))->assertOk()->assertJsonPath('data.title', 'فحص');
    $this->getJson('/api/v1/owner/agenda')->assertJsonPath('data.appointments.0.id', $id)->assertJsonPath('data.appointments.0.pet.id', $pet->id);

    $record = $this->postJson("{$url}/records", ['kind' => 'visit', 'title' => 'فحص', 'recorded_on' => today()->toDateString(), 'appointment_id' => $id])->assertCreated()->json('data.id');
    $this->getJson("{$url}/appointments?status=past")->assertJsonPath('data.0.status', 'done')->assertJsonPath('data.0.record_id', $record);
    $this->postJson("{$url}/appointments/{$id}/close", ['status' => 'cancelled'])->assertConflict();
});

it('lets a vet with the pet in front of them book and prescribe, and protects what they wrote', function (): void {
    [$owner, $doctor] = [signedIn(), vet()];
    $pet = pet($owner);
    actAs($doctor);
    $this->postJson("/api/v1/vet/pets/{$pet->id}/appointments", booking())->assertForbidden();
    openVisit($owner, $pet, $doctor);

    $visit = $this->postJson("/api/v1/vet/pets/{$pet->id}/appointments", booking())->assertCreated()->assertJsonPath('data.by_vet', $doctor->name)->json('data.id');
    $medicine = $this->postJson("/api/v1/vet/pets/{$pet->id}/medicines", ['name' => 'أموكسيسيلين', 'dose' => '1 مل', 'times_per_day' => 2, 'starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(6)->toDateString()])
        ->assertCreated()->json('data.id');
    $this->getJson('/api/v1/vet/dashboard')->assertJsonPath('data.appointments.0.id', $visit);

    actAs($owner);
    $this->putJson("/api/v1/owner/pets/{$pet->id}/appointments/{$visit}", booking())->assertForbidden();
    $this->putJson("/api/v1/owner/pets/{$pet->id}/medicines/{$medicine}", ['name' => 'غيره', 'times_per_day' => 1, 'starts_on' => today()->toDateString()])->assertForbidden();
    $this->postJson("/api/v1/owner/pets/{$pet->id}/appointments/{$visit}/close", ['status' => 'cancelled'])->assertOk();

    expect($doctor->notifications()->count())->toBe(1);
});

it('counts today’s doses and never goes past them', function (): void {
    $pet = pet(signedIn());
    $url = "/api/v1/owner/pets/{$pet->id}/medicines";
    $id = $this->postJson($url, ['name' => 'فيتامين', 'times_per_day' => 2, 'starts_on' => today()->toDateString()])->assertCreated()->assertJsonPath('data.doses_today', 0)->json('data.id');
    $this->postJson("{$url}/{$id}/doses")->assertOk()->assertJsonPath('data.doses_today', 1);
    $this->postJson("{$url}/{$id}/doses")->assertOk()->assertJsonPath('data.doses_today', 2);
    $this->postJson("{$url}/{$id}/doses")->assertConflict();
    $this->deleteJson("{$url}/{$id}/doses")->assertOk()->assertJsonPath('data.doses_today', 1);
    $this->travel(1)->days();
    $this->getJson($url)->assertJsonPath('data.0.doses_today', 0);
    $this->postJson("{$url}/{$id}/stop")->assertOk()->assertJsonPath('data.is_current', false);
    $this->postJson("{$url}/{$id}/doses")->assertConflict();
    $this->getJson("{$url}?status=past")->assertJsonCount(1, 'data');
});

it('starts a medicine from the prescription of a sealed record', function (): void {
    [$owner, $doctor] = [signedIn(), vet()];
    $pet = pet($owner);
    openVisit($owner, $pet, $doctor);
    $this->postJson("/api/v1/vet/pets/{$pet->id}/medical-records", [
        'kind' => 'visit', 'title' => 'التهاب', 'recorded_on' => today()->toDateString(),
        'prescriptions' => [['name' => 'مضاد', 'dose' => 'حبة', 'times_per_day' => 3, 'days' => 5], ['name' => 'مرهم']],
    ])->assertCreated();

    actAs($owner);
    $this->getJson("/api/v1/owner/pets/{$pet->id}/medicines")->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.ends_on', today()->addDays(4)->toDateString())->assertJsonPath('data.0.by_vet', $doctor->name);
});

it('reminds the owner of tomorrow’s visit once, and of medicines each day', function (): void {
    $owner = signedIn();
    $pet = pet($owner, ['species_id' => species('other')]);
    $this->postJson("/api/v1/owner/pets/{$pet->id}/appointments", booking(['starts_at' => now()->addDay()->toIso8601String()]))->assertCreated();
    $this->postJson("/api/v1/owner/pets/{$pet->id}/medicines", ['name' => 'فيتامين', 'times_per_day' => 1, 'starts_on' => today()->toDateString()])->assertCreated();
    $this->artisan('care:remind')->assertSuccessful();
    $this->artisan('care:remind')->assertSuccessful();

    expect($owner->notifications()->count())->toBe(3);
});

it('starts a new day at midnight in Syria and keeps the moment a visit was booked for', function (): void {
    // Half past midnight in Damascus is still the day before in UTC.
    $this->travelTo('2026-06-10T21:30:00Z');
    $pet = pet(signedIn());
    $url = "/api/v1/owner/pets/{$pet->id}";
    expect(today()->toDateString())->toBe('2026-06-11');
    $this->postJson("{$url}/records", ['kind' => 'visit', 'title' => 'فحص ليلي', 'recorded_on' => '2026-06-11'])->assertCreated();
    foreach (['2026-06-12T07:00:00Z', '2026-06-12T10:00:00+03:00'] as $moment) {
        $answer = $this->postJson("{$url}/appointments", booking(['starts_at' => $moment]))->assertCreated()->assertJsonPath('data.days_left', 1);
        expect(new DateTimeImmutable($answer->json('data.starts_at')))->toEqual(new DateTimeImmutable('2026-06-12T07:00:00Z'));
    }
});
