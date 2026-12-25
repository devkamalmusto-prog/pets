<?php

declare(strict_types=1);

use Modules\Billing\Domain\PaymentMethod;
use Modules\Identity\Domain\Role;
use Modules\Media\Domain\Media;
use Modules\Tags\Domain\Look;
use Modules\Tags\Domain\PrintProduct;

/** @return array<string, mixed> */
function look(array $with = []): array
{
    return ['name' => 'بنفسجي', 'shape' => 'round', 'dots' => 'round', 'corners' => 'soft', 'center' => 'paw', 'ink' => '#3e0a69', 'paper' => '#ffffff', 'accent' => '#4fc3a1', ...$with];
}

it('keeps many looks for one code and shows the main one on the card', function (): void {
    $pet = pet(signedIn());
    $url = "/api/v1/owner/pets/{$pet->id}/designs";
    $first = $this->postJson($url, look())->assertCreated()->assertJsonPath('data.is_main', true)->json('data.id');
    $second = $this->postJson($url, look(['name' => 'عظمة', 'shape' => 'bone', 'caption' => 'أنا لونا']))->assertCreated()->assertJsonPath('data.is_main', false)->json('data.id');
    $this->getJson("/api/v1/public/qr/{$pet->qr->code}")->assertJsonPath('data.look.shape', 'round');

    $this->postJson("{$url}/{$second}/main")->assertOk();
    $this->getJson("/api/v1/public/qr/{$pet->qr->code}")->assertJsonPath('data.look.shape', 'bone')->assertJsonPath('data.look.caption', 'أنا لونا');

    $this->deleteJson("{$url}/{$second}")->assertOk();
    $this->getJson($url)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $first)->assertJsonPath('data.0.is_main', true);
});

it('refuses colours a camera cannot read', function (): void {
    $pet = pet(signedIn());

    $this->postJson("/api/v1/owner/pets/{$pet->id}/designs", look(['ink' => '#c9b8e6']))->assertUnprocessable()->assertJsonStructure(['errors' => ['ink']]);
    $this->postJson("/api/v1/owner/pets/{$pet->id}/designs", look(['ink' => '#ffffff', 'paper' => '#000000']))->assertUnprocessable();
});

it('reads every colour it offers', function (): void {
    foreach (Look::COLORS as [$ink, $paper, , $second]) {
        expect(Look::canBeScanned($ink, $paper))->toBeTrue()->and($second === null || Look::canBeScanned($second, $paper))->toBeTrue();
    }
});

it('takes many colours, and each of them must be read', function (): void {
    $url = '/api/v1/owner/pets/'.pet(signedIn())->id.'/designs';
    $colors = ['ink_2' => '#a3173c', 'ink_3' => '#0b5f47', 'ink_4' => '#123c69', 'blend' => 'confetti', 'eye' => '#1b1b1f', 'pupil' => '#a3173c', 'paper_2' => '#fff8ec', 'accent_2' => '#7c3aed', 'lettering' => '#0b5f47'];

    $this->postJson($url, look([...$colors, 'pupils' => 'heart', 'note' => '0944 123 456']))->assertCreated()
        ->assertJsonPath('data.look.ink_4', '#123c69')->assertJsonPath('data.look.pupils', 'heart')->assertJsonPath('data.look.note', '0944 123 456')->assertJsonPath('data.look.line', 'thin');
    foreach (['ink_2', 'eye', 'pupil'] as $field) {
        $this->postJson($url, look([$field => '#e9c46a']))->assertUnprocessable()->assertJsonValidationErrors([$field]);
    }
    $this->postJson($url, look(['paper_2' => '#5b1a99']))->assertUnprocessable()->assertJsonValidationErrors(['ink']);
});

it('puts pictures inside and behind the code, and prints them', function (): void {
    $user = signedIn();
    $pet = pet($user);
    $url = "/api/v1/owner/pets/{$pet->id}/designs";
    $file = fn (string $collection = 'design'): string => $this->postJson('/api/v1/media', ['file' => photo(), 'collection' => $collection])->assertCreated()->json('data.id');
    [$middle, $behind, $own] = [$file(), $file(), $file('pet')];
    $pet->update(['photo_id' => $own]);

    $this->postJson($url, look(['center' => 'picture']))->assertJsonValidationErrors(['picture_id']);
    $this->postJson($url, look(['center' => 'picture', 'picture_id' => $file('pet')]))->assertJsonValidationErrors(['picture_id']);
    // The same grey ground is read alone, but not over a dark picture.
    $this->postJson($url, look(['ink' => '#5b1a99', 'paper' => '#c9c9c9', 'backdrop_id' => $behind, 'veil' => 70]))->assertJsonValidationErrors(['ink']);

    $id = $this->postJson($url, look(['center' => 'picture', 'center_size' => 'large', 'picture_id' => $middle, 'backdrop_id' => $behind, 'veil' => 80]))->assertCreated()
        ->assertJsonPath('data.look.picture.id', $middle)->assertJsonPath('data.look.backdrop.id', $behind)->json('data.id');
    $this->getJson("/api/v1/public/qr/{$pet->qr->code}")->assertJsonPath('data.look.backdrop.id', $behind)->assertJsonPath('data.look.veil', 80);

    $this->putJson("{$url}/{$id}", look(['backdrop_id' => $own]))->assertOk()->assertJsonPath('data.look.backdrop.id', $own);

    // A picture nobody shows any more is let go of.
    $this->putJson("{$url}/{$id}", look(['center' => 'paw', 'picture_id' => $middle, 'backdrop_id' => $behind]))->assertOk()->assertJsonPath('data.look.picture', null)->assertJsonPath('data.look.backdrop.id', $behind);
});

it('lets the next owner keep the pictures of the one before', function (): void {
    $pet = pet(signedIn());
    $photo = $this->postJson('/api/v1/media', ['file' => photo(), 'collection' => 'pet'])->assertCreated()->json('data.id');
    $pet->update(['photo_id' => $photo]);
    $pet->update(['owner_id' => signedIn()->id]);

    $this->patchJson("/api/v1/owner/pets/{$pet->id}", ['name' => 'لولو', 'photo_id' => $photo])->assertOk();
    $this->postJson('/api/v1/owner/pets', ['name' => 'آخر', 'species_id' => $pet->species_id, 'photo_id' => $photo])->assertJsonValidationErrors(['photo_id']);
});

it('keeps designs private to the owner of the pet', function (): void {
    $pet = pet(signedIn());
    signedIn();

    $this->getJson("/api/v1/owner/pets/{$pet->id}/designs")->assertNotFound();
});

it('prints an order from payment to delivery, one step at a time', function (): void {
    $user = signedIn();
    $pet = pet($user);
    $design = $this->postJson("/api/v1/owner/pets/{$pet->id}/designs", look())->json('data.id');
    $product = PrintProduct::query()->where('shape', 'bracelet')->sole();
    $method = PaymentMethod::query()->create(['name' => ['ar' => 'نقداً', 'en' => 'Cash'], 'icon' => 'banknote', 'needs_reference' => false, 'is_active' => true]);

    $this->postJson('/api/v1/owner/print-orders', [
        'pet_id' => $pet->id, 'design_id' => $design, 'product_id' => $product->id, 'quantity' => 2, 'receiver' => 'سارة', 'phone' => '0944123456',
        ...place(), 'address' => 'شارع الحمرا', 'method_id' => $method->id,
    ])->assertCreated()->assertJsonPath('data.status', 'waiting')->assertJsonPath('data.look.shape', 'bracelet')->assertJsonPath('data.look.ink', '#3e0a69')
        ->assertJsonPath('data.payment.amount_usd', 12.0)->assertJsonPath('data.payment.list_usd', 16.0);

    signedIn(Role::ADMIN);
    $order = $this->getJson('/api/v1/admin/print-orders')->assertOk()->json('data.0');
    $this->postJson("/api/v1/admin/print-orders/{$order['id']}", ['status' => 'printing'])->assertConflict();
    $this->postJson("/api/v1/admin/payments/{$order['payment']['id']}", ['decision' => 'confirmed'])->assertOk();
    $this->postJson("/api/v1/admin/print-orders/{$order['id']}", ['status' => 'shipped'])->assertConflict();
    foreach (['printing', 'shipped', 'delivered'] as $step) {
        $this->postJson("/api/v1/admin/print-orders/{$order['id']}", ['status' => $step, 'tracking' => 'SY-9'])->assertOk()->assertJsonPath('data.status', $step);
    }

    expect($user->notifications()->count())->toBe(4);
});

it('hands a public picture to the page that draws a tag, and never a private file', function (): void {
    signedIn();
    $send = fn (string $collection): string => $this->postJson('/api/v1/media', ['file' => photo(), 'collection' => $collection])->assertCreated()->json('data.id');
    $open = Media::query()->findOrFail($send('design'));
    $paper = Media::query()->findOrFail($send('receipt'));

    $this->get("/api/v1/public/media/{$open->path}")->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get("/api/v1/public/media/{$open->thumb_path}")->assertOk();
    $this->get("/api/v1/public/media/{$paper->path}")->assertNotFound();
    $this->get('/api/v1/public/media/design/../../.env')->assertNotFound();
});
