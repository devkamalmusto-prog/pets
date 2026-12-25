<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use Modules\Geo\Domain\Governorate;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\PetStatus;

function opensHome(User $host, array $with = []): string
{
    actAs($host);

    return test()->putJson('api/v1/hosting/me', ['is_open' => true, 'about' => 'بيت هادئ', 'max_pets' => 1, 'comforts' => ['garden', 'gives_medicine'], ...Arr::only(place(), ['governorate_id']), ...$with])->assertOk()->json('data.id');
}

function askStay(array $fields): TestResponse
{
    return test()->postJson('api/v1/hosting/stays', ['starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(4)->toDateString(), ...$fields]);
}

it('asks a host, agrees in a conversation, opens the guide and rates after the pet is home', function (): void {
    $host = User::factory()->create();
    $hostId = opensHome($host, ['price_per_day' => 20000]);
    $this->getJson('api/v1/public/hosts?comforts[]=garden&species_id='.species('cat'))->assertOk()->assertJsonPath('data.0.id', $hostId)->assertJsonPath('data.0.address.address', null);
    $this->getJson('api/v1/public/hosts?free=1')->assertJsonCount(0, 'data');

    $owner = signedIn();
    $pet = pet($owner);
    askStay(['pet_id' => $pet->id, 'host_id' => $hostId, 'message' => 'يحب النوم باكراً'])->assertCreated()
        ->assertJsonPath('data.status', 'asked')->assertJsonPath('data.total', 100000)->assertJsonPath('data.host.phone', null);
    $stay = $this->getJson('api/v1/hosting/stays?status=sent')->assertJsonCount(1, 'data')->json('data.0');
    $this->postJson("api/v1/hosting/stays/{$stay['id']}/answer", ['approve' => true])->assertNotFound();
    $this->getJson("api/v1/chat/{$stay['conversation_id']}/messages")->assertOk()->assertJsonPath('data.0.link.to', "/app/stays/{$stay['id']}")->assertJsonPath('data.0.body', 'يحب النوم باكراً');

    actAs($host);
    expect($host->notifications()->where('data->key', 'hosting::notifications.asked')->count())->toBe(1);
    $guide = $this->postJson("api/v1/hosting/stays/{$stay['id']}/answer", ['approve' => true])->assertOk()->assertJsonPath('data.owner.phone', $owner->phone)->json('data.guide');
    expect($pet->refresh()->status)->toBe(PetStatus::InCare);
    $this->getJson('api/v1/public'.$guide)->assertOk();
    $this->getJson('api/v1/hosting/stays?status=hosting')->assertJsonCount(1, 'data');

    // One pet at a time was the promise.
    $second = User::factory()->create();
    actAs($second);
    $other = askStay(['pet_id' => pet($second)->id, 'host_id' => $hostId])->assertCreated()->json('data.id');
    actAs($host);
    $this->postJson("api/v1/hosting/stays/{$other}/answer", ['approve' => true])->assertStatus(409);

    actAs($owner);
    $this->putJson("api/v1/hosting/stays/{$stay['id']}/rating", ['stars' => 5])->assertStatus(409);
    $this->postJson("api/v1/hosting/stays/{$stay['id']}/return")->assertOk();
    expect($pet->refresh()->status)->toBe(PetStatus::Active);
    $this->putJson("api/v1/hosting/stays/{$stay['id']}/rating", ['stars' => 5, 'words' => 'عناية ممتازة'])->assertOk();
    $this->getJson("api/v1/public/hosts/{$host->slug}")->assertJsonPath('data.rating.stars', 5.0);
    $this->getJson("api/v1/hosting/stays/{$stay['id']}")->assertJsonPath('data.rating.stars', 5);
});

it('puts out a call, takes offers and settles on one', function (): void {
    $owner = signedIn();
    $pet = pet($owner);
    $area = Governorate::query()->firstOrFail()->id;
    askStay(['pet_id' => $pet->id])->assertUnprocessable()->assertJsonValidationErrors('governorate_id');
    $call = askStay(['pet_id' => $pet->id, 'governorate_id' => $area])->assertCreated()->assertJsonPath('data.status', 'open')->json('data.id');
    askStay(['pet_id' => $pet->id, 'governorate_id' => $area])->assertUnprocessable();
    $this->postJson("api/v1/hosting/stays/{$call}/offers")->assertUnprocessable();

    [$one, $two] = User::factory()->count(2)->create();
    foreach ([$one, $two] as $helper) {
        actAs($helper);
        $this->getJson("api/v1/public/stay-calls?governorate_id={$area}")->assertJsonPath('data.0.id', $call)->assertJsonPath('data.0.conversation_id', null);
        $this->postJson("api/v1/hosting/stays/{$call}/offers", ['message' => 'أستطيع أخذه'])->assertCreated();
        $this->postJson("api/v1/hosting/stays/{$call}/offers")->assertStatus(409);
    }

    actAs($owner);
    $offers = $this->getJson("api/v1/hosting/stays/{$call}")->assertJsonCount(2, 'data.answers')->json('data.answers');
    $this->postJson("api/v1/hosting/stays/{$offers[0]['id']}/answer", ['approve' => true])->assertOk()->assertJsonPath('data.status', 'accepted');
    $this->getJson("api/v1/hosting/stays/{$offers[1]['id']}")->assertJsonPath('data.status', 'declined');
    $this->getJson('api/v1/public/stay-calls')->assertJsonCount(0, 'data');

    // Before it begins, either side may step back, and the pet is free again.
    $this->postJson("api/v1/hosting/stays/{$offers[0]['id']}/cancel")->assertOk();
    expect($pet->refresh()->status)->toBe(PetStatus::Active);
    $this->getJson('api/v1/hosting/stays')->assertOk();
    actAs(User::factory()->create());
    $this->getJson("api/v1/hosting/stays/{$offers[0]['id']}")->assertNotFound();
});
