<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Modules\Emergency\Application\BroadcastAlert;
use Modules\Emergency\Domain\LostAlert;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\PetStatus;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

it('tells people near the place, widens the ring once, and stops when the pet is found', function () {
    Queue::fake([BroadcastAlert::class]);
    $near = User::factory()->create(['location' => new GeoPoint(33.52, 36.28)]);
    $farther = User::factory()->create(['location' => new GeoPoint(33.61, 36.29)]);
    $aleppo = User::factory()->create(['location' => new GeoPoint(36.20, 37.13)]);
    $pet = pet(signedIn());
    $url = "api/v1/owner/pets/{$pet->id}/lost-alert";
    $this->postJson($url, ['last_seen_at' => now()->subHour()->toIso8601String(), 'reward' => 'مكافأة', ...place()])->assertCreated();
    $this->postJson($url, ['last_seen_at' => now()->subHour()->toIso8601String(), ...place()])->assertStatus(409);
    Queue::assertPushed(BroadcastAlert::class, 2);

    $owner = $pet->owner;
    $owner->update(['emergency_contact_name' => 'سلمى', 'emergency_contact_phone' => '+963944000111']);
    $this->patchJson("api/v1/owner/pets/{$pet->id}/privacy", ['show_owner' => false])->assertOk();
    $this->getJson("api/v1/public/qr/{$pet->qr->code}")->assertOk()->assertJsonPath('data.owner.name', $owner->name)
        ->assertJsonPath('data.contacts.0', ['role' => 'owner', 'name' => $owner->name, 'phone' => $owner->phone])
        ->assertJsonPath('data.contacts.1', ['role' => 'emergency', 'name' => 'سلمى', 'phone' => '+963944000111']);

    $alert = LostAlert::query()->sole();
    app()->call([new BroadcastAlert($alert->id, 5, 0), 'handle']);
    expect([$near->notifications()->count(), $farther->notifications()->count()])->toBe([1, 0]);
    app()->call([new BroadcastAlert($alert->id, 15, 5), 'handle']);
    expect([$near->notifications()->count(), $farther->notifications()->count(), $aleppo->notifications()->count()])->toBe([1, 1, 0]);

    $this->getJson('api/v1/public/lost-pets?lat=33.51&lng=36.27&km=5')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('api/v1/public/lost-pets?lat=36.20&lng=37.13&km=5')->assertJsonCount(0, 'data');
    $this->postJson("api/v1/owner/lost-alerts/{$alert->id}/resolve", ['outcome' => 'found'])->assertOk();
    expect($pet->refresh()->status)->toBe(PetStatus::Active);
    $this->getJson("api/v1/public/lost-pets/{$alert->id}")->assertNotFound();
});

it('passes a sighting to the owner only', function () {
    $owner = signedIn();
    $pet = pet($owner);
    $id = $this->postJson("api/v1/owner/pets/{$pet->id}/lost-alert", ['last_seen_at' => now()->subHour()->toIso8601String(), ...place()])->json('data.id');

    app('auth')->forgetGuards();
    $this->postJson("api/v1/public/lost-pets/{$id}/sightings", ['location' => ['lat' => 33.5, 'lng' => 36.3], 'seen_at' => now()->toIso8601String(), 'phone' => '0933222111', 'note' => 'قرب الحديقة'])->assertCreated();
    $this->postJson("api/v1/public/qr/{$pet->qr->code}/gps-ping", ['location' => ['lat' => 33.5, 'lng' => 36.31]])->assertSuccessful();
    expect($this->getJson("api/v1/public/lost-pets/{$id}")->assertOk()->getContent())->not->toContain('933222111');

    actAs($owner);
    $this->getJson("api/v1/owner/pets/{$pet->id}/lost-alert")->assertOk()->assertJsonCount(2, 'data.sightings');
});
