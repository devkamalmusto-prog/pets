<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Media\Domain\Media;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Application\Settings\Settings;

/** Each request of the real server starts without what the last one read. */
function nextRequest(): void
{
    app()->forgetScopedInstances();
    app('translator')->setLoaded([]);
}

/** @return array<string, mixed> every field of a group, as its form sends it */
function form(string $group, array $with = []): array
{
    return [...app(SettingRegistry::class)->get($group)->defaults(), ...$with];
}

it('lets only the platform team open the control center', function () {
    signedIn(Role::MODERATOR);

    foreach (['settings', 'settings/look', 'words', 'caches', 'releases'] as $path) {
        $this->getJson("api/v1/admin/{$path}")->assertForbidden();
    }
});

it('gives every setting a default its own rules accept', function () {
    signedIn(Role::ADMIN);

    foreach (app(SettingRegistry::class)->all() as $group) {
        $this->putJson("api/v1/admin/settings/{$group->key}", form($group->key))->assertOk()->assertJsonPath('data.changed', []);
    }
});

it('sends the site and the app only what the team changed, at once', function () {
    signedIn(Role::ADMIN);
    $before = $this->getJson('api/v1/public/setup')->assertOk()->assertJsonPath('data.settings', [])->json('data.version');

    $this->travel(1)->seconds();
    $this->putJson('api/v1/admin/settings/look', form('look', ['brand' => '#112233', 'corners' => '50']))->assertOk()
        ->assertJsonPath('data.changed', ['brand', 'corners']);
    nextRequest();

    $after = $this->getJson('api/v1/public/setup')->assertOk()
        ->assertJsonPath('data.settings.look', ['brand' => '#112233', 'corners' => 50]);
    expect($after->json('data.version'))->not->toBe($before);

    $this->withHeader('If-None-Match', (string) $after->headers->get('ETag'))->getJson('api/v1/public/setup')->assertStatus(304);

    $this->deleteJson('api/v1/admin/settings/look')->assertOk()->assertJsonPath('data.values.brand', '#3e0a69');
    nextRequest();
    $this->flushHeaders()->getJson('api/v1/public/setup')->assertJsonPath('data.settings', []);
});

it('checks each setting while it is typed and keeps private groups off the site', function () {
    signedIn(Role::ADMIN);

    liveCheck('PUT', 'api/v1/admin/settings/look', ['brand' => 'red'], 'brand')->assertUnprocessable();
    liveCheck('PUT', 'api/v1/admin/settings/home', ['sections' => ['hero', 'hero']], 'sections')->assertUnprocessable();
    $this->putJson('api/v1/admin/settings/accounts', form('accounts', ['code_tries' => 9]))->assertOk();
    nextRequest();

    $this->getJson('api/v1/public/setup')->assertJsonMissingPath('data.settings.accounts');
    expect(app(Settings::class)->int('accounts.code_tries'))->toBe(9);
    $this->getJson('api/v1/admin/settings/nothing')->assertNotFound();
});

it('shows a picture chosen for the site and never prunes it', function () {
    Storage::fake('public');
    signedIn(Role::ADMIN);
    $id = $this->postJson('api/v1/media', ['collection' => 'site', 'file' => photo()])->assertCreated()->json('data.id');

    $this->putJson('api/v1/admin/settings/brand', form('brand', ['dog' => $id, 'name' => ['ar' => 'بيتنا', 'en' => 'Ours']]))->assertOk();
    nextRequest();
    $this->getJson('api/v1/public/setup')->assertJsonPath('data.settings.brand.name', 'بيتنا')->assertJsonPath('data.settings.brand.dog.id', $id);

    $this->travel(30)->days();
    $this->artisan('media:prune')->assertSuccessful();
    expect(Media::query()->find($id))->not->toBeNull();
});

it('keeps every file a record points at, and deletes the ones nobody uses', function () {
    Storage::fake('public');
    Storage::fake('local');
    $owner = signedIn();
    $upload = fn (string $for): string => $this->postJson('api/v1/media', ['collection' => $for, 'file' => photo()])->assertCreated()->json('data.id');
    [$used, $loose] = [$upload('pet'), $upload('pet')];
    $this->postJson('api/v1/owner/pets/'.pet($owner)->id.'/relatives', ['kind' => 'sibling', 'name' => 'لولو', 'photo_id' => $used])->assertCreated();

    $this->travel(2)->days();
    $this->artisan('media:prune')->assertSuccessful();
    expect(Media::query()->find($used))->not->toBeNull()->and(Media::query()->withTrashed()->find($loose))->toBeNull();
});

it('shows sections the team writes on the first page', function () {
    Storage::fake('public');
    signedIn(Role::ADMIN);
    $picture = $this->postJson('api/v1/media', ['collection' => 'site', 'file' => photo()])->json('data.id');
    $block = ['title' => ['ar' => 'يوم التبني', 'en' => 'Adoption day'], 'picture_id' => $picture, 'button' => ['ar' => 'شارك'], 'link' => '/occasions', 'is_shown' => true, 'sort' => 1];

    $this->postJson('api/v1/admin/reference/site_blocks', [...$block, 'link' => '//evil.example'])->assertUnprocessable();
    $id = $this->postJson('api/v1/admin/reference/site_blocks', $block)->assertCreated()->assertJsonPath("data.pictures.{$picture}.id", $picture)->json('data.id');
    nextRequest();
    $this->getJson('api/v1/public/site')->assertJsonPath('data.blocks.0.title', 'يوم التبني')->assertJsonPath('data.blocks.0.picture.id', $picture);

    $this->travel(1)->seconds();
    $this->putJson("api/v1/admin/reference/site_blocks/{$id}", [...$block, 'is_shown' => false])->assertOk();
    nextRequest();
    $this->getJson('api/v1/public/site')->assertJsonPath('data.blocks', []);
});

it('rewrites the messages of the API and the texts of the screens', function () {
    signedIn(Role::ADMIN);
    $word = fn (array $body) => $this->putJson('api/v1/admin/words', $body);

    $word(['scope' => 'api', 'key' => 'control::messages.saved', 'value' => ['ar' => 'تمام']])->assertOk();
    $word(['scope' => 'ui', 'key' => 'nav.home', 'value' => ['ar' => 'البداية', 'en' => null]])->assertOk();
    nextRequest();

    $this->putJson('api/v1/admin/settings/billing', form('billing'))->assertJsonPath('message', 'تمام');
    $this->getJson('api/v1/public/setup')->assertJsonPath('data.words', ['nav.home' => 'البداية']);

    $word(['scope' => 'api', 'key' => 'control::messages.saved', 'value' => ['ar' => null]])->assertOk();
    nextRequest();
    $this->putJson('api/v1/admin/settings/billing', form('billing'))->assertJsonPath('message', 'تم الحفظ، والتغيير ظاهر الآن على الموقع والتطبيق.');
});

it('refuses a text that would break the place it is shown in', function (array $body) {
    signedIn(Role::ADMIN);

    $this->putJson('api/v1/admin/words', $body)->assertUnprocessable();
})->with([
    'an unknown message' => [['scope' => 'api', 'key' => 'control::messages.nothing', 'value' => ['ar' => 'x']]],
    'a place nobody fills' => [['scope' => 'api', 'key' => 'control::messages.saved', 'value' => ['ar' => 'أهلاً :pet']]],
    'an open brace' => [['scope' => 'ui', 'key' => 'nav.home', 'value' => ['ar' => 'أهلاً {name']]],
]);

it('stops an old version of the app and offers the new one', function () {
    signedIn(Role::ADMIN);
    $add = fn (string $version, array $with = []) => $this->postJson('api/v1/admin/releases', [
        'platform' => 'android', 'version' => $version, 'notes' => ['ar' => "جديد {$version}"], 'link' => 'https://example.com/pety.apk', ...$with,
    ])->assertCreated()->json('data.id');
    $from = function (string $app) {
        nextRequest();

        return $this->withHeader('X-App', $app);
    };

    $add('1.0.0');
    $this->travel(1)->seconds();
    $second = $add('1.10.0');

    $from('android/1.9.0')->getJson('api/v1/public/setup')->assertJsonPath('data.app.state', 'update')->assertJsonPath('data.app.latest', '1.10.0');
    $from('android/1.9.0')->getJson('api/v1/public/site')->assertOk();
    $from('android/1.10.0')->getJson('api/v1/public/setup')->assertJsonPath('data.app.state', 'current');

    $this->travel(1)->seconds();
    $this->putJson("api/v1/admin/releases/{$second}", ['platform' => 'android', 'version' => '1.10.0', 'link' => 'https://example.com/pety.apk', 'is_required' => true, 'is_stopped' => false])->assertOk();
    $from('android/1.9.0')->getJson('api/v1/public/site')->assertStatus(426)->assertJsonPath('meta.code', 'update_required');
    $from('android/1.9.0')->getJson('api/v1/public/setup')->assertOk()->assertJsonPath('data.app.state', 'stopped');
    $from('ios/1.0.0')->getJson('api/v1/public/site')->assertOk();
    $from('')->getJson('api/v1/public/site')->assertOk();

    $this->travel(1)->seconds();
    $this->putJson("api/v1/admin/releases/{$second}", ['platform' => 'android', 'version' => '1.10.0', 'is_required' => false, 'is_stopped' => true])->assertOk();
    $from('android/1.10.0')->getJson('api/v1/public/site')->assertStatus(426);
    $from('android/1.0.0')->getJson('api/v1/public/site')->assertOk();
});

it('closes the platform for everyone but the team', function () {
    $owner = User::factory()->create();
    $admin = signedIn(Role::ADMIN);
    $this->putJson('api/v1/admin/settings/service', form('service', ['closed' => true, 'message' => ['ar' => 'نعود الساعة الخامسة']]))->assertOk();
    nextRequest();
    $this->getJson('api/v1/public/site')->assertOk();

    actAs($owner);
    nextRequest();
    $this->getJson('api/v1/public/site')->assertStatus(503)->assertJsonPath('meta.code', 'closed');
    $this->getJson('api/v1/public/setup')->assertOk()->assertJsonPath('data.settings.service.message', 'نعود الساعة الخامسة');

    actAs($admin);
    nextRequest();
    $this->putJson('api/v1/admin/settings/service', form('service'))->assertOk();
    actAs($owner);
    nextRequest();
    $this->getJson('api/v1/public/site')->assertOk();
});

it('switches a kept answer off, changes its time and clears it', function () {
    signedIn(Role::ADMIN);
    $made = 0;
    $read = function () use (&$made): int {
        nextRequest();

        return app(PlatformCache::class)->remember(CacheArea::Site, 'test', function () use (&$made): int {
            return ++$made;
        });
    };

    expect($read())->toBe(1)->and($read())->toBe(1);

    $this->travel(1)->seconds();
    $this->postJson('api/v1/admin/caches/clear', ['area' => 'search'])->assertOk();
    expect($read())->toBe(1);
    $this->postJson('api/v1/admin/caches/clear', ['area' => 'site'])->assertOk();
    expect($read())->toBe(2);

    $this->putJson('api/v1/admin/settings/caches', form('caches', ['site_on' => false]))->assertOk();
    expect($read())->toBe(3)->and($read())->toBe(4);

    $this->getJson('api/v1/admin/caches')->assertOk()->assertJsonCount(count(CacheArea::cases()), 'data')->assertJsonPath('data.0.on', false);
    $this->postJson('api/v1/admin/caches/clear')->assertOk();
    Cache::flush();
});
