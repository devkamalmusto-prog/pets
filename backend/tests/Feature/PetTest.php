<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetStatus;
use Modules\Pets\Domain\QrScan;

it('creates a card with its own code and an address the owner cannot choose', function () {
    signedIn();
    $data = $this->postJson('api/v1/owner/pets', ['name' => 'لوزة', 'species_id' => species('cat'), 'gender' => 'female', 'birth_date' => '2023-04-02', 'slug' => 'my-own', 'owner_id' => 'x'])
        ->assertCreated()->json('data');

    expect($data['slug'])->not->toBe('my-own')->and($data['qr']['code'])->toHaveLength(8);
    $this->getJson("api/v1/public/pets/{$data['slug']}")->assertOk()->assertJsonPath('data.name', 'لوزة');
});

it('hides one owner’s pets from another', function () {
    $pet = pet(User::factory()->create());
    signedIn();
    foreach ([['GET', ''], ['PATCH', ''], ['DELETE', ''], ['GET', '/records'], ['GET', '/pedigree'], ['GET', '/doctors'], ['POST', '/vet-pin'], ['GET', '/lost-alert']] as [$method, $path]) {
        $this->json($method, "api/v1/owner/pets/{$pet->id}{$path}", ['name' => 'x'])->assertNotFound();
    }
});

it('hides the phone in normal mode and shows it only when lost and allowed', function () {
    $owner = signedIn(with: ['phone' => '+963944555666']);
    $pet = pet($owner);
    $url = "api/v1/public/qr/{$pet->qr->code}";

    expect($this->getJson($url)->assertOk()->getContent())->not->toContain('944555666');
    $this->postJson("api/v1/owner/pets/{$pet->id}/lost-alert", ['last_seen_at' => now()->subHour()->toIso8601String(), ...place()])->assertCreated();
    expect($this->getJson($url)->assertOk()->assertJsonPath('data.status', PetStatus::Lost->value)->getContent())->toContain('944555666');

    $this->patchJson("api/v1/owner/pets/{$pet->id}/privacy", ['lost_show_phone' => false])->assertOk();
    expect($this->getJson($url)->getContent())->not->toContain('944555666');
});

it('counts scans', function () {
    $pet = pet(User::factory()->create());
    $this->getJson("api/v1/public/qr/{$pet->qr->code}")->assertOk();
    expect(QrScan::query()->where('qr_token_id', $pet->qr->id)->count())->toBe(1);
    $this->getJson('api/v1/public/qr/NOPENOPE')->assertNotFound();
});

it('bins, restores and erases a pet, unless its history must stay', function () {
    $owner = signedIn();
    $pet = pet($owner);
    $this->deleteJson("api/v1/owner/pets/{$pet->id}")->assertOk();
    $this->getJson("api/v1/public/pets/{$pet->slug}")->assertNotFound();
    $this->getJson('api/v1/owner/pets?trashed=1')->assertJsonPath('data.0.id', $pet->id);
    $this->postJson("api/v1/owner/pets/{$pet->id}/restore")->assertOk();
    $this->postJson("api/v1/owner/pets/{$pet->id}/records", ['kind' => 'visit', 'title' => 'فحص', 'recorded_on' => today()->toDateString()])->assertCreated();
    $this->deleteJson("api/v1/owner/pets/{$pet->id}")->assertOk();
    $this->deleteJson("api/v1/owner/pets/{$pet->id}/purge")->assertStatus(409)->assertJsonPath('meta.dependents.medicalRecords', 1);

    $plain = pet($owner);
    $this->deleteJson("api/v1/owner/pets/{$plain->id}")->assertOk();
    $this->deleteJson("api/v1/owner/pets/{$plain->id}/purge")->assertOk();
    expect(Pet::query()->withTrashed()->find($plain->id))->toBeNull();
});

it('transfers a pet with its history once the new owner accepts', function () {
    $from = signedIn();
    $to = User::factory()->create();
    $pet = pet($from);
    $this->postJson("api/v1/owner/pets/{$pet->id}/transfer", ['login' => $to->email])->assertCreated();

    actAs($to);
    $id = $this->getJson('api/v1/owner/transfers')->assertOk()->json('data.0.id');
    $this->postJson("api/v1/owner/transfers/{$id}/accept")->assertOk();
    expect($pet->refresh()->owner_id)->toBe($to->id)->and($pet->ownerships()->count())->toBe(2);
    $this->getJson("api/v1/owner/pets/{$pet->id}")->assertOk();

    actAs($from);
    $this->getJson("api/v1/owner/pets/{$pet->id}")->assertNotFound();
});

it('opens a pet for adoption and hands it over', function () {
    $from = signedIn();
    $pet = pet($from);
    $this->patchJson("api/v1/owner/pets/{$pet->id}/status", ['status' => 'for_adoption'])->assertOk();
    $this->getJson('api/v1/public/pets?status=for_adoption')->assertOk()->assertJsonPath('data.0.slug', $pet->slug);

    $to = signedIn();
    $this->postJson("api/v1/owner/adopt/{$pet->slug}", ['message' => 'لدينا بيت كبير وقطة أخرى هادئة.'])->assertCreated();
    actAs($from);
    $id = $this->getJson('api/v1/owner/adoption-requests')->assertOk()->json('data.0.id');
    $this->getJson("api/v1/owner/adoption-requests/{$id}")->assertOk()->assertJsonPath('data.incoming', true);
    signedIn();
    $this->getJson("api/v1/owner/adoption-requests/{$id}")->assertNotFound();
    actAs($from);
    $this->postJson("api/v1/owner/adoption-requests/{$id}/accept")->assertOk();
    expect($pet->refresh()->owner_id)->toBe($from->id);

    actAs($to);
    $transfer = $this->getJson('api/v1/owner/transfers')->json('data.0.id');
    $this->postJson("api/v1/owner/transfers/{$transfer}/accept")->assertOk();
    expect($pet->refresh()->owner_id)->toBe($to->id)->and($pet->status)->toBe(PetStatus::Active);
});

it('gives a sitter a private link that ends with the stay', function () {
    $pet = pet(signedIn(), ['dietary_notes' => 'وجبتان يومياً']);
    $this->postJson("api/v1/owner/pets/{$pet->id}/care", ['caretaker_name' => 'رنا', 'starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(3)->toDateString()])->assertCreated();
    $stay = $this->getJson("api/v1/owner/pets/{$pet->id}/care")->assertOk()->json('data.0');
    $token = basename($stay['url']);
    $this->getJson("api/v1/public/care/{$token}")->assertOk()->assertJsonFragment(['dietary_notes' => 'وجبتان يومياً']);
    $this->postJson("api/v1/owner/pets/{$pet->id}/care/{$stay['id']}/close")->assertOk();
    $this->getJson("api/v1/public/care/{$token}")->assertNotFound();
});

it('re-encodes photos as WebP and keeps medical files private', function () {
    Storage::fake('media-local');
    Storage::fake('media-private-local');
    signedIn();
    $media = $this->postJson('api/v1/media', ['collection' => 'pet', 'file' => photo()])->assertCreated()->json('data');
    expect($media['mime'])->toBe('image/webp')->and($media['url'])->toEndWith('.webp')->and($media['width'])->toBe(900);

    $private = $this->postJson('api/v1/media', ['collection' => 'medical', 'file' => photo()])->assertCreated()->json('data.url');
    expect($private)->toContain('expiration=');
    $this->postJson('api/v1/media', ['collection' => 'pet', 'file' => UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;')])->assertUnprocessable();
});

it('lets the team find any pet, remove it and bring it back', function () {
    $pet = pet(signedIn(), ['name' => 'برقوق']);
    $this->getJson('api/v1/admin/pets')->assertForbidden();

    signedIn(Role::ADMIN);
    $this->getJson('api/v1/admin/pets?q='.$pet->qr->code)->assertOk()->assertJsonPath('data.0.name', 'برقوق')->assertJsonPath('data.0.owner.name', $pet->owner->name);
    $this->deleteJson("api/v1/admin/pets/{$pet->id}")->assertOk();
    $this->getJson("api/v1/public/pets/{$pet->slug}")->assertNotFound();
    $this->getJson('api/v1/admin/pets?trashed=1&q=برقوق')->assertJsonCount(1, 'data');
    $this->postJson("api/v1/admin/pets/{$pet->id}/restore")->assertOk();
    $this->getJson("api/v1/public/pets/{$pet->slug}")->assertOk();
});
