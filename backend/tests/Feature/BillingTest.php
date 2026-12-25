<?php

declare(strict_types=1);

use Modules\Billing\Domain\ExchangeRate;
use Modules\Billing\Domain\PaymentMethod;
use Modules\Billing\Domain\Plan;
use Modules\Billing\Domain\Subscription;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;

function payMethod(bool $needsReference = true): PaymentMethod
{
    return PaymentMethod::query()->create(['name' => ['ar' => 'محفظة', 'en' => 'Wallet'], 'icon' => 'wallet', 'needs_reference' => $needsReference, 'is_active' => true])->refresh();
}

function plan(array $with = []): Plan
{
    return Plan::query()->create(['name' => ['ar' => 'باقة', 'en' => 'Plan'], 'pet_limit' => 3, 'months' => 1, 'price_usd' => 5, 'offer_usd' => 4, ...$with])->refresh();
}

function rate(float $rate = 121.5, int $roundTo = 5): ExchangeRate
{
    return ExchangeRate::query()->create(['rate' => $rate, 'round_to' => $roundTo, 'created_by' => User::factory()->create()->id]);
}

/** @return array<string, mixed> */
function newPet(string $name = 'لونا'): array
{
    return ['name' => $name, 'species_id' => species('cat'), 'birth_date' => '2023-01-01'];
}

it('shows visitors both prices in dollars and pounds, and an offer only while it lasts', function (): void {
    rate(121.5, 5);
    Plan::query()->forceDelete();
    plan();
    plan(['price_usd' => 10, 'offer_usd' => 7, 'offer_ends_on' => today()->subDay()]);

    $this->getJson('/api/v1/public/plans')->assertOk()
        ->assertJsonPath('data.0.price.list_usd', 5.0)->assertJsonPath('data.0.price.usd', 4.0)->assertJsonPath('data.0.price.saving', 20)
        ->assertJsonPath('data.0.price.list_syp', 610.0)->assertJsonPath('data.0.price.syp', 490.0)
        ->assertJsonPath('data.1.price.usd', 10.0)->assertJsonPath('data.1.price.saving', 0);
});

it('starts the free plan by itself, once, and asks for a larger plan when it is full', function (): void {
    $user = signedIn();
    $this->postJson('/api/v1/owner/pets', newPet())->assertCreated();
    $this->getJson('/api/v1/owner/subscription')->assertOk()->assertJsonPath('data.current.is_free', true)->assertJsonPath('data.current.pet_limit', 1);
    $this->postJson('/api/v1/owner/pets', newPet('ريكس'))->assertStatus(402)->assertJsonPath('meta.limit', 1);

    expect(Subscription::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('keeps the card and lost reports open after a subscription ends, but adds nothing new', function (): void {
    $user = signedIn();
    $pet = pet($user);
    $this->getJson('/api/v1/owner/subscription')->assertOk();
    $this->travel(2)->months();
    actAs($user);

    $this->postJson("/api/v1/owner/pets/{$pet->id}/records", ['kind' => 'visit', 'title' => 'فحص', 'recorded_on' => today()->toDateString()])->assertStatus(402);
    $this->getJson("/api/v1/public/qr/{$pet->qr->code}")->assertOk();
    $this->postJson("/api/v1/owner/pets/{$pet->id}/lost-alert", [...place(), 'last_seen_at' => now()->subHour()->toIso8601String()])->assertCreated();
});

it('opens the paid plan only when the payment is confirmed, at the price of that day', function (): void {
    rate(120, 1);
    [$plan, $method] = [plan(), payMethod()];
    $user = signedIn();

    $this->postJson('/api/v1/owner/subscriptions', ['plan_id' => $plan->id, 'method_id' => $method->id])->assertUnprocessable()->assertJsonPath('errors.reference.0', fn ($text) => is_string($text));
    $id = $this->postJson('/api/v1/owner/subscriptions', ['plan_id' => $plan->id, 'method_id' => $method->id, 'reference' => 'TX-1'])
        ->assertCreated()->assertJsonPath('data.amount_usd', 4.0)->assertJsonPath('data.amount_syp', 480.0)->assertJsonPath('data.status', 'pending')->json('data.id');
    $this->postJson('/api/v1/owner/subscriptions', ['plan_id' => $plan->id, 'method_id' => $method->id, 'reference' => 'TX-2'])->assertConflict();
    $this->getJson('/api/v1/owner/subscription')->assertJsonPath('data.current.is_free', true)->assertJsonPath('data.waiting.id', $id);

    rate(200, 1);
    signedIn(Role::ADMIN);
    $this->getJson('/api/v1/admin/payments?status=pending')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.buyer.name', $user->name);
    $this->postJson("/api/v1/admin/payments/{$id}", ['decision' => 'confirmed'])->assertOk()->assertJsonPath('data.amount_syp', 480.0);
    $this->postJson("/api/v1/admin/payments/{$id}", ['decision' => 'confirmed'])->assertConflict();

    actAs($user);
    $this->getJson('/api/v1/owner/subscription')->assertJsonPath('data.current.pet_limit', 3)->assertJsonPath('data.current.ends_on', today()->addMonthNoOverflow()->subDay()->toDateString());
});

it('adds a renewal after the days already paid for', function (): void {
    [$plan, $method, $admin] = [plan(), payMethod(false), User::factory()->role(Role::ADMIN)->create()];
    $user = signedIn();
    foreach ([1, 2] as $month) {
        actAs($user);
        $id = $this->postJson('/api/v1/owner/subscriptions', ['plan_id' => $plan->id, 'method_id' => $method->id])->assertCreated()->json('data.id');
        actAs($admin);
        $this->postJson("/api/v1/admin/payments/{$id}", ['decision' => 'confirmed'])->assertOk();
    }
    actAs($user);

    $this->getJson('/api/v1/owner/subscription')->assertJsonPath('data.paid_until', fn (string $date) => str_starts_with($date, today()->addMonthNoOverflow()->addMonthNoOverflow()->subDay()->toDateString()));
});

it('needs a reason to decline, tells the buyer, and lets them cancel only their own payment', function (): void {
    [$plan, $method] = [plan(), payMethod(false)];
    $user = signedIn();
    $id = $this->postJson('/api/v1/owner/subscriptions', ['plan_id' => $plan->id, 'method_id' => $method->id])->json('data.id');

    signedIn();
    $this->postJson("/api/v1/owner/payments/{$id}/cancel")->assertNotFound();
    $this->getJson('/api/v1/admin/payments')->assertForbidden();
    signedIn(Role::ADMIN);
    $this->postJson("/api/v1/admin/payments/{$id}", ['decision' => 'rejected'])->assertUnprocessable();
    $this->postJson("/api/v1/admin/payments/{$id}", ['decision' => 'rejected', 'note' => 'رقم العملية غير موجود'])->assertOk();

    expect($user->notifications()->count())->toBe(1);
    actAs($user);
    $this->postJson('/api/v1/owner/subscriptions', ['plan_id' => $plan->id, 'method_id' => $method->id])->assertCreated();
});

it('manages plans, methods and rates from the admin area only', function (): void {
    signedIn();
    $this->postJson('/api/v1/admin/rates', ['rate' => 100, 'round_to' => 1])->assertForbidden();

    signedIn(Role::ADMIN);
    $this->postJson('/api/v1/admin/rates', ['rate' => 118.25, 'round_to' => 5])->assertCreated()->assertJsonPath('data.rate', 118.25);
    $fields = ['name' => ['ar' => 'باقة', 'en' => 'Plan'], 'price_usd' => 5, 'months' => 1, 'is_featured' => false, 'is_active' => true];
    $this->postJson('/api/v1/admin/reference/plans', [...$fields, 'offer_usd' => 9])->assertUnprocessable();
    $this->postJson('/api/v1/admin/reference/plans', [...$fields, 'offer_usd' => 3, 'offer_ends_on' => '2030-01-01'])->assertCreated()->assertJsonPath('data.offer_ends_on', '2030-01-01');
    $this->getJson('/api/v1/options/plans')->assertNotFound();
});

it('reminds people once before their subscription ends', function (): void {
    $user = signedIn();
    $this->getJson('/api/v1/owner/subscription');
    $this->travelTo(today()->addMonthNoOverflow()->subDays(4));
    $this->artisan('billing:remind')->assertSuccessful();
    $this->artisan('billing:remind')->assertSuccessful();

    expect($user->notifications()->count())->toBe(1);
});
