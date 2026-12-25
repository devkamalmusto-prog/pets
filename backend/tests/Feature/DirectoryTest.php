<?php

declare(strict_types=1);

use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Directory\Domain\Specialty;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;

/** @return array<string, mixed> */
function clinicForm(array $with = []): array
{
    return ['kind' => 'clinic', 'name' => 'عيادة الرحمة البيطرية', 'phone' => '0114445566', 'license_number' => 'CL-77', ...place(), ...$with];
}

it('lists an organization with its place only after the admin approves it', function () {
    $owner = signedIn();
    $org = $this->postJson('api/v1/org', clinicForm())->assertCreated()->json('data');
    $this->getJson("api/v1/public/organizations/{$org['slug']}")->assertNotFound();

    $admin = signedIn(Role::ADMIN);
    $this->getJson('api/v1/admin/reviews/organizations')->assertOk()->assertJsonPath('data.0.id', $org['id']);
    $this->postJson("api/v1/admin/reviews/organizations/{$org['id']}", ['decision' => 'approved'])->assertOk();

    $this->getJson("api/v1/public/organizations/{$org['slug']}")->assertOk()->assertJsonPath('data.name', 'عيادة الرحمة البيطرية');
    $this->getJson('api/v1/public/organizations?kind=clinic&governorate_id='.place()['governorate_id'])->assertJsonCount(1, 'data');
    $this->getJson('api/v1/public/organizations?governorate_id='.place('حلب')['governorate_id'])->assertJsonCount(0, 'data');
    $this->getJson('api/v1/public/organizations?lat=33.5&lng=36.27&km=10')->assertJsonCount(1, 'data');
    expect($owner->notifications()->count())->toBe(1)->and($admin->id)->not->toBe($owner->id);
});

it('separates one organization’s team from another', function () {
    signedIn();
    $org = $this->postJson('api/v1/org', clinicForm())->json('data');
    signedIn();
    $this->getJson("api/v1/org/{$org['id']}")->assertNotFound();
    $this->patchJson("api/v1/org/{$org['id']}", ['name' => 'مسروق'])->assertNotFound();
    $this->postJson("api/v1/org/{$org['id']}/branches", ['name' => 'فرع', ...place()])->assertNotFound();
});

it('adds branches and invites a teammate who has to accept', function () {
    $owner = signedIn();
    $org = $this->postJson('api/v1/org', clinicForm())->json('data');
    $this->postJson("api/v1/org/{$org['id']}/branches", ['name' => 'فرع حلب', ...place('حلب')])->assertCreated();

    $mate = User::factory()->create();
    $member = $this->postJson("api/v1/org/{$org['id']}/members", ['login' => $mate->email, 'role' => 'staff'])->assertCreated()->json('data.id');
    actAs($mate);
    $this->postJson("api/v1/org/members/{$member}/accept")->assertOk();
    $this->getJson('api/v1/org')->assertOk()->assertJsonPath('data.0.organization.id', $org['id']);
    $this->patchJson("api/v1/org/{$org['id']}", ['about' => 'x'])->assertNotFound();
    actAs($owner);
    $this->getJson("api/v1/org/{$org['id']}/members")->assertJsonCount(2, 'data');
});

it('turns a person into a vet once approved', function () {
    $user = signedIn();
    $this->putJson('api/v1/me/vet-profile', ['license_number' => 'SY-1234', 'specialty_id' => Specialty::query()->firstOrFail()->id, 'about' => 'طبيب حيوانات أليفة', ...place()])->assertSuccessful();
    $this->getJson('api/v1/vet/dashboard')->assertForbidden();

    signedIn(Role::ADMIN);
    $id = $this->getJson('api/v1/admin/reviews/vets')->json('data.0.id');
    $this->getJson("api/v1/admin/reviews/vets/{$id}")->assertOk()->assertJsonPath('data.license_number', 'SY-1234');
    $this->postJson("api/v1/admin/reviews/vets/{$id}", ['decision' => 'rejected'])->assertUnprocessable();
    $this->postJson("api/v1/admin/reviews/vets/{$id}", ['decision' => 'approved'])->assertOk();

    actAs($user);
    $this->getJson('api/v1/vet/dashboard')->assertOk();
    $this->getJson('api/v1/public/vets')->assertJsonPath('data.0.person.name', $user->name);
});

it('finds everything from one search box, spelling mistakes included', function () {
    $owner = signedIn();
    pet($owner, ['name' => 'فلافي', 'is_public' => true]);
    $org = $this->postJson('api/v1/org', clinicForm())->json('data');
    Organization::query()->whereKey($org['id'])->firstOrFail()->update(['status' => ReviewStatus::Approved]);

    $this->getJson('api/v1/public/search?q='.urlencode('الرحمه'))->assertOk()->assertJsonPath('data.0.type', 'organization');
    $this->getJson('api/v1/public/search?q='.urlencode('فلافى'))->assertJsonPath('data.0.type', 'pet');
    $this->getJson('api/v1/public/search?type=organization&governorate_id='.place()['governorate_id'])->assertJsonCount(1, 'data');
});
