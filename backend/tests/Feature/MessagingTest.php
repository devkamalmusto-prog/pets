<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Identity\Infrastructure\Mail\CodeMail;
use Modules\Identity\Infrastructure\Mail\NoticeMail;
use Modules\Messaging\Application\MessagingSettings;
use Modules\Messaging\Domain\Channel;
use Modules\Messaging\Domain\ChannelSettings;
use Modules\Messaging\Domain\Device;
use Symfony\Component\Mailer\Exception\TransportException;

/** @return array{project_id: string, client_email: string, private_key: string} a key file made for the test, as Google shapes it */
function keyFile(): array
{
    openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $key);

    return ['type' => 'service_account', 'project_id' => 'pety-test', 'client_email' => 'push@pety-test.iam.gserviceaccount.com', 'private_key' => $key];
}

function channel(Channel $channel, array $values): void
{
    app(MessagingSettings::class)->save($channel, ['enabled' => true, ...$values]);
}

function sentCode(): string
{
    $code = '';
    Mail::assertQueued(CodeMail::class, function (CodeMail $mail) use (&$code): bool {
        preg_match('/>(\d{6})</', $mail->render(), $found);
        $code = $found[1];

        return true;
    });

    return $code;
}

/** Signs in over HTTP, because a device belongs to a real access token. */
function realSignIn(User $user): string
{
    return test()->postJson('api/v1/auth/login', ['login' => $user->email, 'password' => 'Password1'])->json('data.token');
}

function register(string $token, string $device, string $platform = 'android'): TestResponse
{
    app('auth')->forgetGuards();

    return test()->withToken($token)->putJson('api/v1/me/device', ['token' => $device, 'platform' => $platform]);
}

it('resets a password with the trial SMS code until a provider is connected', function () {
    $user = User::factory()->create(['phone' => '+963944123456']);

    $this->postJson('api/v1/auth/forgot', ['login' => '0944123456'])->assertOk()->assertJsonPath('meta.channel', 'sms')->assertJsonPath('meta.trial_code', '123456');
    $this->postJson('api/v1/auth/reset', ['login' => '0944123456', 'code' => '654321', 'password' => 'NewPass12'])->assertUnprocessable();
    $this->postJson('api/v1/auth/reset', ['login' => '0944123456', 'code' => '123456', 'password' => 'NewPass12'])->assertOk();
    $this->postJson('api/v1/auth/login', ['login' => $user->email, 'password' => 'NewPass12'])->assertOk();
});

it('never lets the trial code open an account of the team', function () {
    User::factory()->role(Role::ADMIN)->create(['phone' => '+963944123456']);

    $this->postJson('api/v1/auth/forgot', ['login' => '0944123456'])->assertOk();
    $this->postJson('api/v1/auth/reset', ['login' => '0944123456', 'code' => '123456', 'password' => 'NewPass12'])->assertUnprocessable();
});

it('sends a random code through the SMS provider once there is one', function () {
    channel(Channel::Sms, ['url' => 'https://sms.example.com/send', 'auth_header' => 'Bearer secret', 'extra' => ['sender' => 'Pety']]);
    Http::fake(['sms.example.com/*' => Http::response(['ok' => true])]);
    User::factory()->create(['phone' => '+963944123456']);

    $this->postJson('api/v1/auth/forgot', ['login' => '0944123456'])->assertOk()->assertJsonPath('meta.trial_code', null);

    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer secret') && $request['to'] === '+963944123456'
        && $request['sender'] === 'Pety' && preg_match('/\d{6}/', $request['text']) === 1);
    $this->postJson('api/v1/auth/reset', ['login' => '0944123456', 'code' => '123456', 'password' => 'NewPass12'])->assertUnprocessable();
});

it('resets a password by email', function () {
    Mail::fake();
    $user = User::factory()->create();

    $this->postJson('api/v1/auth/forgot', ['login' => $user->email])->assertOk()->assertJsonPath('meta.channel', 'email')->assertJsonPath('meta.trial_code', null);
    $this->postJson('api/v1/auth/reset', ['login' => $user->email, 'code' => sentCode(), 'password' => 'NewPass12'])->assertOk();
});

it('moves an account to a new email only after the new one answers', function () {
    Mail::fake();
    $user = signedIn();
    $old = $user->email;

    $this->postJson('api/v1/me/contact', ['login' => 'new@example.com', 'password' => 'wrong'])->assertJsonValidationErrorFor('password');
    $this->postJson('api/v1/me/contact', ['login' => 'new@example.com', 'password' => 'Password1'])->assertOk()->assertJsonPath('meta.channel', 'email');
    expect($user->fresh()->email)->toBe($old);

    $this->postJson('api/v1/me/contact/confirm', ['code' => sentCode()])->assertOk()->assertJsonPath('data.email', 'new@example.com');
    Mail::assertQueued(NoticeMail::class, fn (NoticeMail $mail) => $mail->hasTo($old));
});

it('adds a phone number with a code, and keeps at least one way to sign in', function () {
    $user = signedIn(with: ['phone' => null]);
    $this->deleteJson('api/v1/me/contact/email')->assertStatus(409);

    $this->postJson('api/v1/me/contact', ['login' => '0933 111 222', 'password' => 'Password1'])->assertOk()->assertJsonPath('meta.trial_code', '123456');
    $this->postJson('api/v1/me/contact/confirm', ['code' => '123456'])->assertOk()->assertJsonPath('data.phone', '+963933111222');
    actAs($user);
    $this->deleteJson('api/v1/me/contact/email')->assertOk()->assertJsonPath('data.email', null);
});

it('does not change an email or phone through the profile form', function () {
    $user = signedIn();
    $this->patchJson('api/v1/me', ['name' => 'اسم جديد', 'email' => 'sneaky@example.com', 'preferences' => ['mail' => false]])
        ->assertOk()->assertJsonPath('data.email', $user->email)->assertJsonPath('data.preferences.mail', false)->assertJsonPath('data.preferences.push', true);
});

it('keeps channel secrets encrypted and never sends them back', function () {
    signedIn(Role::ADMIN);
    $mail = ['enabled' => true, 'host' => 'smtp.example.com', 'port' => 587, 'encryption' => 'tls', 'username' => 'pety', 'password' => 'hush-hush', 'from_address' => 'hello@example.com'];

    $this->putJson('api/v1/admin/messaging/mail', $mail)->assertOk()->assertJsonPath('data.has_password', true)->assertJsonMissingPath('data.password');
    $this->putJson('api/v1/admin/messaging/mail', [...$mail, 'port' => 465, 'password' => null])->assertOk()->assertJsonPath('data.has_password', true);

    expect(app(MessagingSettings::class)->of(Channel::Mail)['password'])->toBe('hush-hush')
        ->and(ChannelSettings::query()->sole()->getRawOriginal('values'))->not->toContain('hush-hush');
    $this->getJson('api/v1/admin/messaging')->assertOk()->assertJsonPath('data.trial_code', '123456')->assertDontSee('hush-hush');
});

it('asks for the missing settings before a channel is turned on', function () {
    signedIn(Role::ADMIN);
    $this->putJson('api/v1/admin/messaging/mail', ['enabled' => true, 'encryption' => 'tls'])->assertJsonValidationErrors(['host', 'port', 'from_address']);
    $this->putJson('api/v1/admin/messaging/push', ['enabled' => true])->assertJsonValidationErrorFor('service_account');
    $this->putJson('api/v1/admin/messaging/push', ['enabled' => true, 'service_account' => '{"type":"other"}'])->assertJsonPath('errors.service_account.0', __('messaging::errors.wrong_key_file'));
    $this->postJson('api/v1/admin/messaging/mail/test', ['to' => 'me@example.com'])->assertStatus(409);
});

it('tells the admin why a test message failed', function () {
    signedIn(Role::ADMIN);
    channel(Channel::Mail, ['host' => 'smtp.example.com', 'from_address' => 'hello@example.com']);
    Mail::shouldReceive('to->sendNow')->andThrow(new TransportException('Connection refused'));

    $this->postJson('api/v1/admin/messaging/mail/test', ['to' => 'me@example.com'])->assertUnprocessable()
        ->assertJsonPath('errors.to.0', fn (string $text) => str_contains($text, 'Connection refused'));
});

it('pushes notifications to the signed-in devices and forgets the dead ones', function () {
    $user = User::factory()->create();
    register(realSignIn($user), 'phone-1')->assertOk();
    register(realSignIn($user), 'browser-1', 'web')->assertOk();
    channel(Channel::Push, ['service_account' => keyFile()]);
    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'google-token']),
        'fcm.googleapis.com/*' => fn ($request) => $request['message']['token'] === 'browser-1' ? Http::response([], 404) : Http::response(['name' => 'sent']),
    ]);

    app(Notify::class)->handle($user, 'pets::notifications.spotted', ['pet' => 'لولو'], '/app/pets', 'map-pin');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'projects/pety-test/messages:send') && $request->hasHeader('Authorization', 'Bearer google-token')
        && str_contains($request['message']['notification']['body'], 'لولو') && $request['message']['data']['link'] === '/app/pets');
    expect(Device::query()->pluck('token')->all())->toBe(['phone-1']);
});

it('stops messages to a device when its person signs out or another one signs in on it', function () {
    [$first, $second] = User::factory(2)->create();
    $token = realSignIn($first);
    register($token, 'shared-phone')->assertOk();
    register(realSignIn($second), 'shared-phone')->assertOk();
    expect(Device::query()->sole()->user_id)->toBe($second->id);

    register($token, 'own-phone')->assertOk();
    app('auth')->forgetGuards();
    $this->withToken($token)->postJson('api/v1/auth/logout')->assertOk();
    expect(Device::query()->where('user_id', $first->id)->exists())->toBeFalse();
});

it('lets the team choose how each kind of notification travels', function () {
    signedIn(Role::ADMIN);
    channel(Channel::Mail, ['host' => 'smtp.example.com', 'from_address' => 'hello@example.com']);
    $reader = User::factory()->create();
    $key = 'community::notifications.commented';

    $kinds = $this->getJson('api/v1/admin/notification-kinds')->assertOk()->json('data');
    expect(count($kinds))->toBeGreaterThan(30)->and(collect($kinds)->firstWhere('key', $key)['mail'])->toBeFalse();

    app(Notify::class)->handle($reader, $key, ['person' => 'سامر'], '/community', 'message-circle');
    expect(Mail::getSymfonyTransport()->messages())->toBeEmpty();

    $this->putJson('api/v1/admin/notification-kinds', ['key' => $key, 'push' => false, 'mail' => true])->assertOk();
    app(Notify::class)->handle($reader, $key, ['person' => 'سامر'], '/community', 'message-circle');
    expect(Mail::getSymfonyTransport()->messages()->sole()->getOriginalMessage()->getTo()[0]->getAddress())->toBe($reader->email);
});

it('writes to a chosen audience', function () {
    $admin = signedIn(Role::ADMIN);
    $vet = User::factory()->role(Role::VET)->create(['locale' => 'en']);
    $owner = User::factory()->create();
    $role = Role::idOf(Role::VET);

    $this->getJson("api/v1/admin/broadcasts/audience?role_id={$role}")->assertOk()->assertJsonPath('data.people', 1);
    $this->postJson('api/v1/admin/broadcasts', ['text' => ['ar' => 'صيانة الليلة'], 'link' => 'https://evil.example', 'push' => true, 'mail' => false])->assertJsonValidationErrorFor('link');
    $this->postJson('api/v1/admin/broadcasts', ['text' => ['ar' => 'لقاء الأطباء', 'en' => 'Vets meet'], 'link' => '/vet', 'push' => true, 'mail' => false, 'role_id' => $role])->assertCreated();

    $this->getJson('api/v1/admin/broadcasts')->assertOk()->assertJsonPath('data.0.people_count', 1)->assertJsonPath('data.0.finished', true)->assertJsonPath('data.0.author', $admin->name);
    actAs($vet);
    $this->getJson('api/v1/me/notifications', ['Accept-Language' => 'en'])->assertOk()->assertJsonPath('data.0.text', 'Vets meet')->assertJsonPath('data.0.link', '/vet');
    actAs($owner);
    $this->getJson('api/v1/me/notifications')->assertOk()->assertJsonCount(0, 'data');
});

it('keeps the messaging area closed to everyone else', function () {
    signedIn(Role::VET);
    foreach (['admin/messaging', 'admin/notification-kinds', 'admin/broadcasts'] as $url) {
        $this->getJson("api/v1/{$url}")->assertForbidden();
    }
    $this->getJson('api/v1/public/push')->assertOk()->assertJsonPath('data', null);
});
