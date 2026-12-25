<?php

declare(strict_types=1);

use Modules\Billing\Domain\Plan;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Gender;
use Modules\Pets\Domain\Pet;

it('links own pets at once and refuses impossible parents', function () {
    $owner = signedIn();
    $child = pet($owner, ['birth_date' => '2024-01-01']);
    $father = pet($owner, ['birth_date' => '2020-01-01', 'gender' => 'male']);
    $dog = pet($owner, ['species_id' => species('dog'), 'birth_date' => '2019-01-01']);
    $url = "api/v1/owner/pets/{$child->id}/parents";

    $this->postJson($url, ['role' => 'sire', 'parent_code' => $father->qr->code])->assertCreated();
    $this->postJson($url, ['role' => 'dam', 'parent_code' => $father->qr->code])->assertUnprocessable();
    $this->postJson($url, ['role' => 'dam', 'parent_code' => $dog->qr->code])->assertUnprocessable();
    $this->postJson("api/v1/owner/pets/{$father->id}/parents", ['role' => 'sire', 'parent_code' => $child->qr->code])->assertUnprocessable();

    $this->getJson("api/v1/owner/pets/{$child->id}/pedigree")->assertOk()->assertJsonPath('data.ancestors.s.name', $father->name);
    $this->deleteJson("{$url}/sire")->assertOk();
    expect($child->refresh()->sire_id)->toBeNull();
});

it('asks the other owner before linking their pet', function () {
    $other = User::factory()->create();
    $father = pet($other, ['birth_date' => '2019-01-01', 'gender' => 'male']);
    $child = pet(signedIn(), ['birth_date' => '2024-01-01']);
    $this->postJson("api/v1/owner/pets/{$child->id}/parents", ['role' => 'sire', 'parent_code' => $father->qr->code])->assertCreated();
    expect($child->refresh()->sire_id)->toBeNull();

    actAs($other);
    $id = $this->getJson('api/v1/owner/pedigree-verifications')->assertOk()->json('data.0.id');
    $this->postJson("api/v1/owner/pedigree-verifications/{$id}/respond", ['approve' => true])->assertOk();
    expect($child->refresh()->sire_id)->toBe($father->id);
});

it('makes a card for every newborn and warns about close relatives', function () {
    $owner = subscribed(signedIn());
    $grandmother = pet($owner, ['birth_date' => '2016-01-01', 'gender' => 'female']);
    $mother = pet($owner, ['birth_date' => '2020-01-01', 'gender' => 'female', 'dam_id' => $grandmother->id]);
    $brother = pet($owner, ['birth_date' => '2020-01-01', 'gender' => 'male', 'dam_id' => $grandmother->id]);
    $birth = ['born_on' => today()->subWeek()->toDateString(), 'sire_code' => $brother->qr->code, 'newborns' => [['name' => 'واحد', 'gender' => 'male'], ['name' => 'اثنان']]];
    $url = "api/v1/owner/pets/{$mother->id}/litters";

    $this->postJson($url, $birth)->assertStatus(409)->assertJsonPath('meta.common.0', $grandmother->name);
    $this->postJson($url, [...$birth, 'accept_kinship' => true])->assertCreated()->assertJsonPath('data.confirmed', true);

    $kids = Pet::query()->where('dam_id', $mother->id)->get();
    expect($kids)->toHaveCount(2)->and($kids[0]->sire_id)->toBe($brother->id)->and($kids[0]->birth_date->toDateString())->toBe($birth['born_on']);
    $this->getJson("api/v1/owner/pets/{$kids[0]->id}/pedigree")->assertJsonPath('data.ancestors.dd.id', $grandmother->id)->assertJsonCount(1, 'data.siblings');
});

it('draws relatives without a card next to those who have one', function (): void {
    $owner = signedIn();
    $father = pet($owner, ['gender' => 'male', 'species_id' => species('cat')]);
    $pet = pet($owner, ['species_id' => species('cat'), 'sire_id' => $father->id]);
    $url = "/api/v1/owner/pets/{$pet->id}/relatives";
    $grandmother = $this->postJson($url, ['kind' => 'ancestor', 'place' => 'dd', 'name' => 'سلمى', 'birth_year' => 2015, 'note' => 'من حلب'])->assertCreated()->json('data.id');
    $this->postJson($url, ['kind' => 'ancestor', 'place' => 'dd', 'name' => 'غيرها'])->assertUnprocessable();
    $this->postJson($url, ['kind' => 'ancestor', 'place' => 's', 'name' => 'أب قديم'])->assertCreated();
    $this->postJson($url, ['kind' => 'sibling', 'name' => 'توتو', 'gender' => 'male'])->assertCreated();
    // What was written for the father continues the child's tree upwards.
    $this->postJson("/api/v1/owner/pets/{$father->id}/relatives", ['kind' => 'ancestor', 'place' => 's', 'name' => 'الجد'])->assertCreated();

    $this->getJson("/api/v1/owner/pets/{$pet->id}/pedigree")->assertOk()
        ->assertJsonPath('data.ancestors.s.id', $father->id)->assertJsonPath('data.ancestors.s.written', false)
        ->assertJsonPath('data.ancestors.dd.name', 'سلمى')->assertJsonPath('data.ancestors.dd.gender', 'female')->assertJsonPath('data.ancestors.dd.mine', true)
        ->assertJsonPath('data.ancestors.ss.name', 'الجد')->assertJsonPath('data.ancestors.ss.mine', false)
        ->assertJsonPath('data.siblings.0.name', 'توتو');

    $this->putJson("{$url}/{$grandmother}", ['name' => 'سلمى الأولى'])->assertOk()->assertJsonPath('data.place', 'dd');
    $this->deleteJson("{$url}/{$grandmother}")->assertOk();
    signedIn();
    $this->postJson($url, ['kind' => 'sibling', 'name' => 'غريب'])->assertNotFound();
});

it('shows the family on the card only while the owner allows it', function (): void {
    $pet = pet(signedIn());
    $this->postJson("/api/v1/owner/pets/{$pet->id}/relatives", ['kind' => 'ancestor', 'place' => 's', 'name' => 'فهد'])->assertCreated();
    $card = "/api/v1/public/qr/{$pet->qr->code}";
    $this->getJson($card)->assertJsonPath('data.family.ancestors.s.name', 'فهد');
    $this->patchJson("/api/v1/owner/pets/{$pet->id}/privacy", ['show_family' => false])->assertOk();
    $this->getJson($card)->assertJsonPath('data.family', null);
});

it('finds the other parents of a pet’s children', function (): void {
    $owner = signedIn();
    [$father, $mother] = [pet($owner, ['gender' => 'male']), pet($owner, ['gender' => 'female'])];
    pet($owner, ['sire_id' => $father->id, 'dam_id' => $mother->id]);

    $this->getJson("/api/v1/owner/pets/{$father->id}/pedigree")->assertJsonCount(1, 'data.mates')->assertJsonPath('data.mates.0.id', $mother->id);
});

it('writes a mating into both trees once the other owner agrees, then takes the birth from it', function (): void {
    $other = User::factory()->create();
    $male = pet($other, ['gender' => 'male', 'birth_date' => '2020-01-01']);
    $owner = subscribed(signedIn());
    $female = pet($owner, ['gender' => 'female', 'birth_date' => '2020-01-01']);
    $url = "api/v1/owner/pets/{$female->id}/matings";
    $day = today()->subDays(70)->toDateString();

    $this->postJson($url, ['mate_code' => $female->qr->code])->assertUnprocessable()->assertJsonValidationErrors('mate_code');
    $this->postJson($url, ['mate_code' => pet($other, ['gender' => 'female'])->qr->code])->assertUnprocessable();
    $mating = $this->postJson($url, ['mate_code' => $male->qr->code, 'met_on' => $day])->assertCreated()->assertJsonPath('data.status', 'pending')->json('data');
    expect($mating['expected_on'])->toBe(today()->subDays(5)->toDateString());
    $this->postJson($url, ['mate_code' => $male->qr->code, 'met_on' => $day])->assertUnprocessable();
    $this->postJson("api/v1/owner/matings/{$mating['id']}/respond", ['approve' => true])->assertNotFound();
    $this->getJson("api/v1/owner/pets/{$female->id}/pedigree")->assertJsonCount(0, 'data.mates');

    actAs($other);
    $this->getJson('api/v1/owner/matings')->assertJsonPath('data.0.incoming', true);
    $this->postJson("api/v1/owner/matings/{$mating['id']}/respond", ['approve' => true])->assertOk();
    $this->getJson("api/v1/owner/pets/{$male->id}/pedigree")->assertJsonPath('data.mates.0.id', $female->id)->assertJsonPath('data.matings.0.id', $mating['id']);

    actAs($owner);
    $this->postJson("api/v1/owner/pets/{$female->id}/litters", ['born_on' => today()->subDays(6)->toDateString(), 'mating_id' => $mating['id'], 'newborns' => [['name' => 'لولو'], ['name' => 'سمسم', 'gender' => 'male']]])
        ->assertCreated()->assertJsonPath('data.confirmed', true);
    expect(Pet::query()->where(['sire_id' => $male->id, 'dam_id' => $female->id])->count())->toBe(2)
        ->and($other->notifications()->where('data->key', 'lineage::notifications.born')->count())->toBe(1);
    $this->deleteJson("api/v1/owner/matings/{$mating['id']}")->assertStatus(409);

    actAs($other);
    $this->getJson("api/v1/owner/pets/{$male->id}/pedigree")->assertJsonCount(2, 'data.offspring')->assertJsonPath('data.litters.0.mate', $female->name);
});

it('lets a parent claim a child on the platform, and let go of it', function (): void {
    $other = User::factory()->create();
    $child = pet($other, ['birth_date' => '2024-01-01']);
    $father = pet(signedIn(), ['gender' => 'male', 'birth_date' => '2020-01-01']);
    $url = "api/v1/owner/pets/{$father->id}/children";
    $this->postJson($url, ['child_code' => 'AAAAAAAA'])->assertUnprocessable();
    $this->postJson($url, ['child_code' => $child->qr->code])->assertCreated();
    expect($child->refresh()->sire_id)->toBeNull();

    $mine = $father->owner;
    actAs($other);
    $id = $this->getJson('api/v1/owner/pedigree-verifications')->assertJsonPath('data.0.incoming', true)->json('data.0.id');
    $this->postJson("api/v1/owner/pedigree-verifications/{$id}/respond", ['approve' => true])->assertOk();
    expect($child->refresh()->sire_id)->toBe($father->id);

    actAs($mine);
    $this->deleteJson("{$url}/{$child->id}")->assertOk();
    expect($child->refresh()->sire_id)->toBeNull();
});

it('tells the owner when a birth is near, once', function (): void {
    $owner = signedIn();
    $female = pet($owner, ['gender' => 'female']);
    $male = pet($owner, ['gender' => 'male']);
    $this->postJson("api/v1/owner/pets/{$female->id}/matings", ['mate_id' => $male->id, 'met_on' => today()->subDays(60)->toDateString()])->assertCreated()->assertJsonPath('data.status', 'accepted');
    $this->artisan('family:remind')->assertSuccessful();
    $this->artisan('family:remind')->assertSuccessful();
    expect($owner->notifications()->where('data->key', 'lineage::notifications.birth_near')->count())->toBe(1);
});

it('lets newborns in without taking room in the plan until they grow', function (): void {
    $owner = signedIn();
    $dam = pet($owner, ['gender' => Gender::Female, 'birth_date' => '2022-01-01']);
    Plan::query()->create(['name' => ['ar' => 'باقة', 'en' => 'Plan'], 'pet_limit' => 1, 'months' => 1, 'price_usd' => 0]);

    $this->postJson("api/v1/owner/pets/{$dam->id}/litters", ['born_on' => today()->subDays(3)->toDateString(), 'newborns' => [['name' => 'قمر', 'gender' => 'female'], ['name' => 'سكر', 'gender' => 'male']]])->assertCreated();
    $this->postJson("api/v1/owner/pets/{$dam->id}/litters", ['born_on' => today()->subDays(200)->toDateString(), 'newborns' => [['name' => 'كبير', 'gender' => 'male']]])->assertStatus(402);
});
