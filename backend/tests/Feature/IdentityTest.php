<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Identity\Infrastructure\Mail\CodeMail;

it('registers with an email, sends a code and verifies it', function () {
    Mail::fake();
    $response = $this->postJson('api/v1/auth/register', ['name' => 'سامر الحلبي', 'login' => 'samer@example.com', 'password' => 'Password1'])
        ->assertCreated()->assertJsonPath('success', true)->assertJsonPath('data.user.role.key', Role::OWNER);

    $code = null;
    Mail::assertQueued(CodeMail::class, function (CodeMail $mail) use (&$code): bool {
        preg_match('/\d{6}/', $mail->render(), $match);
        $code = $match[0];

        return true;
    });

    $this->withToken($response->json('data.token'));
    $this->postJson('api/v1/auth/verify', ['code' => '000000'])->assertUnprocessable()->assertJsonPath('errors.code.0', __('identity::errors.wrong_code'));
    $this->postJson('api/v1/auth/verify', ['code' => $code])->assertOk();
    expect(User::query()->where('email', 'samer@example.com')->sole()->verified_at)->not->toBeNull();
});

it('signs in with a local phone number and keeps the password secret', function () {
    User::factory()->create(['phone' => '+963944123456']);

    $this->postJson('api/v1/auth/login', ['login' => '0944 123 456', 'password' => 'Password1'])->assertOk()
        ->assertJsonMissingPath('data.user.password');
    $this->postJson('api/v1/auth/login', ['login' => '0944 123 456', 'password' => 'wrong'])->assertUnprocessable()->assertJsonValidationErrorFor('password');
});

it('locks an account after five wrong passwords', function () {
    $user = User::factory()->create();
    foreach (range(1, 5) as $ignored) {
        $this->postJson('api/v1/auth/login', ['login' => $user->email, 'password' => 'nope'])->assertUnprocessable();
    }
    $this->postJson('api/v1/auth/login', ['login' => $user->email, 'password' => 'Password1'])->assertTooManyRequests();
});

it('refuses a suspended account, even with a live token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('web')->plainTextToken;
    $user->update(['status' => 'suspended']);

    $this->withToken($token)->getJson('api/v1/me')->assertUnauthorized();
    $this->postJson('api/v1/auth/login', ['login' => $user->email, 'password' => 'Password1'])->assertForbidden();
});

it('checks one field while the person types, and changes nothing', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    liveCheck('POST', 'api/v1/auth/register', ['login' => 'taken@example.com'], 'login')
        ->assertUnprocessable()->assertJsonValidationErrorFor('login')->assertJsonMissingPath('errors.name');
    liveCheck('POST', 'api/v1/auth/register', ['login' => 'free@example.com'], 'login')->assertNoContent();
    expect(User::query()->where('email', 'free@example.com')->exists())->toBeFalse();
});

it('answers in the language of the request', function () {
    $this->postJson('api/v1/auth/login', [], ['Accept-Language' => 'en'])->assertJsonPath('errors.login.0', fn (string $text) => preg_match('/[a-z]/', $text) === 1);
    $this->postJson('api/v1/auth/login', [], ['Accept-Language' => 'ar'])->assertJsonPath('errors.login.0', fn (string $text) => preg_match('/\p{Arabic}/u', $text) === 1 && ! str_contains($text, 'validation.'));
});

it('keeps every admin area closed to other roles', function (string $role) {
    signedIn($role);
    foreach (['admin/overview', 'admin/users', 'admin/audit', 'admin/alerts', 'admin/reports', 'admin/reviews/vets', 'admin/reference/cities'] as $url) {
        $this->getJson("api/v1/{$url}")->assertForbidden()->assertJsonPath('success', false);
    }
})->with([Role::OWNER, Role::VET]);

it('asks visitors to sign in with the same envelope', function () {
    $this->getJson('api/v1/owner/pets')->assertUnauthorized()->assertJsonStructure(['success', 'message', 'data', 'meta', 'errors']);
    $this->getJson('api/v1/nothing-here')->assertNotFound()->assertJsonStructure(['success', 'message', 'data', 'meta', 'errors']);
});

it('lets an admin suspend, delete and restore a user but not themselves', function () {
    $admin = signedIn(Role::ADMIN);
    $user = User::factory()->create();

    $this->getJson("api/v1/admin/users/{$user->id}")->assertOk()->assertJsonPath('data.name', $user->name);
    $this->patchJson("api/v1/admin/users/{$user->id}", ['status' => 'suspended'])->assertOk();
    $this->deleteJson("api/v1/admin/users/{$user->id}")->assertOk();
    $this->getJson('api/v1/admin/users?trashed=1')->assertOk()->assertJsonPath('data.0.id', $user->id);
    $this->postJson("api/v1/admin/users/{$user->id}/restore")->assertOk();
    $this->deleteJson("api/v1/admin/users/{$admin->id}")->assertStatus(409);
});
