<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Modules\Health\Domain\MedicalRecord;
use Modules\Health\Domain\Protocol;
use Modules\Health\Domain\Reminder;
use Modules\Pets\Domain\QrToken;
use Modules\Shared\Domain\BusinessException;

it('works out the next vaccine from the last one', function () {
    $pet = pet(signedIn());
    $rabies = Protocol::query()->where('species_id', $pet->species_id)->where('name->en', 'Rabies vaccine')->sole();
    $this->postJson("api/v1/owner/pets/{$pet->id}/records", [
        'kind' => 'vaccine', 'title' => 'لقاح السعار', 'protocol_id' => $rabies->id, 'recorded_on' => today()->subDays(300)->toDateString(), 'doctor_name' => 'د. هالة', 'doctor_phone' => '0944000111',
    ])->assertCreated()->assertJsonPath('data.sealed', false);

    $due = collect($this->getJson("api/v1/owner/pets/{$pet->id}/next-due")->assertOk()->json('data'))->firstWhere('protocol_id', $rabies->id);
    expect($due['days_left'])->toBe(65);
    $this->getJson("api/v1/owner/pets/{$pet->id}/doctors")->assertJsonPath('data.0.visits_count', 1)->assertJsonPath('data.0.phone', '+963944000111');
    $this->getJson('api/v1/owner/reminders')->assertOk()->assertJsonPath('data.0.pet.id', $pet->id);
});

it('tells owners once about what is due this week', function () {
    $owner = signedIn();
    $pet = pet($owner);
    $this->postJson("api/v1/owner/pets/{$pet->id}/records", ['kind' => 'visit', 'title' => 'متابعة', 'recorded_on' => today()->subDay()->toDateString(), 'next_due_on' => today()->addDays(3)->toDateString()])->assertCreated();
    $this->artisan('care:remind')->assertSuccessful();
    $count = $owner->notifications()->count();
    expect($count)->toBeGreaterThan(0)->and(Reminder::query()->where('due_on', '<=', today()->addDays(7))->whereNull('notified_at')->count())->toBe(0);
    $this->artisan('care:remind')->assertSuccessful();
    expect($owner->notifications()->count())->toBe($count);
});

it('opens the file with the owner’s code, seals what the vet writes, and locks it for good', function () {
    $owner = signedIn();
    $pet = pet($owner);
    $pin = $this->postJson("api/v1/owner/pets/{$pet->id}/vet-pin")->assertOk()->json('data.pin');

    $vet = actAs(vet());
    $this->getJson("api/v1/vet/pets/{$pet->id}")->assertForbidden();
    $this->postJson('api/v1/vet/access-pet', ['code' => $pet->qr->code, 'pin' => '111111'])->assertUnprocessable();
    $this->postJson('api/v1/vet/access-pet', ['code' => $pet->qr->code, 'pin' => $pin])->assertCreated();
    $this->postJson('api/v1/vet/access-pet', ['code' => $pet->qr->code, 'pin' => $pin])->assertUnprocessable();
    $this->getJson("api/v1/vet/pets/{$pet->id}")->assertOk()->assertJsonPath('data.name', $pet->name);

    $record = $this->postJson("api/v1/vet/pets/{$pet->id}/medical-records", [
        'kind' => 'visit', 'title' => 'التهاب أذن', 'diagnosis' => 'فطريات', 'recorded_on' => today()->toDateString(), 'weight_kg' => 4.2, 'advice' => 'أبقِ الأذن جافة', 'prescriptions' => [['name' => 'قطرة', 'dose' => 'مرتان يومياً', 'how' => 'بعد التنظيف']],
    ])->assertCreated()->assertJsonPath('data.sealed', true)->json('data');
    $this->getJson("api/v1/vet/pets/{$pet->id}/medical-records/{$record['id']}")->assertOk()->assertJsonPath('data.prescriptions.0.name', 'قطرة');
    $this->postJson("api/v1/vet/pets/{$pet->id}/medical-records", ['kind' => 'visit', 'title' => 'تصحيح', 'recorded_on' => today()->toDateString(), 'amends_id' => $record['id']])->assertCreated();
    $this->postJson("api/v1/vet/pets/{$pet->id}/verify-age", ['birth_date' => '2022-05-01'])->assertOk();
    $this->getJson('api/v1/vet/dashboard')->assertOk()->assertJsonPath('data.sealed_total', 2)->assertJsonPath('data.patients_total', 1);
    expect((float) $pet->refresh()->weight_kg)->toBe(4.2)->and($vet->id)->not->toBe($owner->id);

    actAs($owner);
    $url = "api/v1/owner/pets/{$pet->id}/records/{$record['id']}";
    $this->getJson($url)->assertOk()->assertJsonPath('data.diagnosis', 'فطريات');

    // A pharmacy that scans the sheet reads the prescription, and nothing about the owner.
    app('auth')->forgetGuards();
    $sheet = $this->getJson("api/v1/public/prescriptions/{$record['rx_code']}")->assertOk()->assertJsonPath('data.advice', 'أبقِ الأذن جافة')
        ->assertJsonPath('data.medicines.0.how', 'بعد التنظيف')->assertJsonPath('data.doctor.name', $vet->name)->assertJsonPath('data.sealed', true);
    expect($sheet->getContent())->not->toContain($owner->name)->not->toContain($owner->phone);
    $this->getJson('api/v1/public/prescriptions/'.str_repeat('a', 20))->assertNotFound();
    signedIn();
    $this->getJson($url)->assertNotFound();
    actAs($owner);
    $this->putJson($url, ['kind' => 'visit', 'title' => 'x', 'recorded_on' => today()->toDateString()])->assertStatus(409);
    $this->deleteJson($url)->assertStatus(409);
    $this->patchJson("api/v1/owner/pets/{$pet->id}", ['birth_date' => '2020-01-01'])->assertUnprocessable();
    expect(MedicalRecord::query()->whereNotNull('sealed_at')->count())->toBe(2)->and($owner->notifications()->count())->toBeGreaterThan(2);
});

it('closes the visit after four hours and the code after five wrong tries', function () {
    $pet = pet(signedIn());
    $pin = $this->postJson("api/v1/owner/pets/{$pet->id}/vet-pin")->json('data.pin');
    actAs(vet());
    foreach (range(1, 5) as $ignored) {
        $this->postJson('api/v1/vet/access-pet', ['code' => $pet->qr->code, 'pin' => '000000'])->assertUnprocessable();
    }
    $this->postJson('api/v1/vet/access-pet', ['code' => $pet->qr->code, 'pin' => $pin])->assertUnprocessable();

    QrToken::query()->where('pet_id', $pet->id)->update(['vet_pin_attempts' => 0]);
    $this->postJson('api/v1/vet/access-pet', ['code' => $pet->qr->code, 'pin' => $pin])->assertCreated();
    $this->travel(5)->hours();
    $this->getJson("api/v1/vet/pets/{$pet->id}")->assertForbidden();
});

it('keeps the seal even against a direct database model change', function () {
    $pet = pet(signedIn());
    $record = MedicalRecord::query()->create(['pet_id' => $pet->id, 'author_id' => $pet->owner_id, 'kind' => 'visit', 'title' => 'x', 'recorded_on' => today(), 'sealed_at' => now()]);
    expect(fn () => $record->update(['title' => 'y']))->toThrow(BusinessException::class)
        ->and(DB::table('medical_records')->where('id', $record->id)->value('title'))->toBe('x');
});
