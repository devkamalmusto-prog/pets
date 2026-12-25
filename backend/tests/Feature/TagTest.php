<?php

declare(strict_types=1);

use Modules\Billing\Domain\PaymentMethod;
use Modules\Identity\Domain\Role;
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
