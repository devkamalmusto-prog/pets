<?php

declare(strict_types=1);

/** @return array<string, mixed> */
function occasion(string $petId, array $with = []): array
{
    return ['host_pet_id' => $petId, 'kind' => 'outing', 'title' => 'نزهة في الحديقة', 'starts_at' => now()->addDays(5)->toIso8601String(), 'is_public' => true, 'address' => 'حديقة تشرين', ...place(), ...$with];
}

it('lets pets join a public outing, and shows the exact place only to those who are coming', function (): void {
    $host = signedIn();
    $id = $this->postJson('/api/v1/owner/occasions', occasion(pet($host)->id))->assertCreated()->assertJsonPath('data.hosting', true)->json('data.id');
    $slug = $this->getJson('/api/v1/public/occasions')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.address.address', null)->json('data.0.slug');
    $this->getJson("/api/v1/public/occasions/{$slug}")->assertOk()->assertJsonPath('data.address.location', null);

    $guest = signedIn();
    $pet = pet($guest);
    $this->getJson("/api/v1/owner/occasions/{$id}")->assertOk()->assertJsonPath('data.hosting', false)->assertJsonPath('data.address.address', null);
    $this->postJson("/api/v1/owner/occasions/{$id}/join", ['pet_id' => $pet->id])->assertCreated();
    $this->postJson("/api/v1/owner/occasions/{$id}/join", ['pet_id' => $pet->id])->assertUnprocessable();
    $this->getJson("/api/v1/owner/occasions/{$id}")->assertOk()->assertJsonPath('data.address.address', null);

    actAs($host);
    $request = $this->getJson("/api/v1/owner/occasions/{$id}")->assertJsonPath('data.guests.0.status', 'pending')->json('data.guests.0.id');
    $this->postJson("/api/v1/owner/occasion-guests/{$request}/respond", ['approve' => true])->assertOk();

    actAs($guest);
    $this->getJson("/api/v1/owner/occasions/{$id}")->assertJsonPath('data.address.address', 'حديقة تشرين')->assertJsonPath('data.guests_count', 1);
    $this->deleteJson("/api/v1/owner/occasion-guests/{$request}")->assertOk();
    $this->getJson("/api/v1/public/occasions/{$slug}")->assertJsonPath('data.guests_count', 0);
});

it('plans a marriage between two owners, one partner only, of the right kind', function (): void {
    $groomOwner = signedIn();
    $groom = pet($groomOwner, ['gender' => 'male', 'species_id' => species('cat')]);
    $brideOwner = signedIn();
    $bride = pet($brideOwner, ['gender' => 'female', 'species_id' => species('cat')]);
    $dog = pet($brideOwner, ['gender' => 'female', 'species_id' => species('dog')]);
    $tom = pet($brideOwner, ['gender' => 'male', 'species_id' => species('cat')]);

    actAs($groomOwner);
    $marriage = fn (string $code) => occasion($groom->id, ['kind' => 'marriage', 'title' => 'زواج', 'guest_code' => $code]);
    $this->postJson('/api/v1/owner/occasions', $marriage($dog->qr->code))->assertUnprocessable();
    $this->postJson('/api/v1/owner/occasions', $marriage($tom->qr->code))->assertUnprocessable();
    $id = $this->postJson('/api/v1/owner/occasions', $marriage($bride->qr->code))->assertCreated()->json('data.id');
    $this->postJson("/api/v1/owner/occasions/{$id}/guests", ['guest_code' => $bride->qr->code])->assertConflict();

    actAs($brideOwner);
    $guest = $this->getJson('/api/v1/owner/occasions')->assertJsonCount(1, 'data')->json('data.0.id');
    $invitation = $this->getJson("/api/v1/owner/occasions/{$guest}")->json('data.guests.0.id');
    $this->postJson("/api/v1/owner/occasion-guests/{$invitation}/respond", ['approve' => true])->assertOk();

    expect($brideOwner->notifications()->count())->toBe(1)->and($groomOwner->notifications()->count())->toBe(1);
});

it('warns before close relatives marry', function (): void {
    $owner = signedIn();
    $mother = pet($owner, ['gender' => 'female', 'species_id' => species('cat')]);
    $brother = pet($owner, ['gender' => 'male', 'species_id' => species('cat'), 'dam_id' => $mother->id]);
    $sister = pet($owner, ['gender' => 'female', 'species_id' => species('cat'), 'dam_id' => $mother->id]);
    $fields = occasion($brother->id, ['kind' => 'marriage', 'title' => 'زواج', 'guest_code' => $sister->qr->code]);

    $this->postJson('/api/v1/owner/occasions', $fields)->assertConflict()->assertJsonPath('meta.common.0', $mother->name);
    $this->postJson('/api/v1/owner/occasions', [...$fields, 'accept_kinship' => true])->assertCreated()->assertJsonPath('data.guests.0.status', 'accepted');
});

it('keeps places within the limit, and closes when cancelled', function (): void {
    $host = signedIn();
    $id = $this->postJson('/api/v1/owner/occasions', occasion(pet($host)->id, ['max_guests' => 1]))->json('data.id');
    $this->postJson("/api/v1/owner/occasions/{$id}/guests", ['guest_code' => pet($host)->qr->code])->assertCreated();
    $this->postJson("/api/v1/owner/occasions/{$id}/guests", ['guest_code' => pet($host)->qr->code])->assertConflict();
    $this->postJson("/api/v1/owner/occasions/{$id}/cancel")->assertOk();
    $this->postJson("/api/v1/owner/occasions/{$id}/cancel")->assertConflict();
    $this->getJson('/api/v1/public/occasions')->assertJsonCount(0, 'data');
});

it('reminds everyone once, the day before', function (): void {
    $host = signedIn();
    $this->postJson('/api/v1/owner/occasions', occasion(pet($host)->id, ['starts_at' => now()->addDay()->toIso8601String()]))->assertCreated();
    $this->artisan('occasions:remind')->assertSuccessful();
    $this->artisan('occasions:remind')->assertSuccessful();

    expect($host->notifications()->count())->toBe(1);
});
