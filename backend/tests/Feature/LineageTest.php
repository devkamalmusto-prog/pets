<?php

declare(strict_types=1);

use Modules\Identity\Domain\User;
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
    $owner = signedIn();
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
