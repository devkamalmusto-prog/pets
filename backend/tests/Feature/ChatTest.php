<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Modules\Chat\Infrastructure\Database\Seeders\StickerSeeder;
use Modules\Directory\Domain\MemberRole;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\OrganizationKind;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Shared\Application\LiveEvent;

function say(string $chat, array $with): TestResponse
{
    return test()->postJson("/api/v1/chat/{$chat}/messages", ['key' => Str::uuid()->toString(), ...$with]);
}

it('carries words, stickers and photos between two people, once each', function (): void {
    Storage::fake('public');
    Storage::fake('local');
    $this->seed(StickerSeeder::class);
    $stickers = $this->getJson('/api/v1/public/stickers')->assertOk()->assertJsonCount(4, 'data')->assertJsonCount(8, 'data.0.stickers')->json('data.0.stickers');

    $sami = signedIn();
    $rana = User::factory()->role(Role::OWNER)->create();
    $chat = $this->postJson('/api/v1/chat', ['person_id' => $rana->id])->assertOk()->assertJsonPath('data.name', $rana->name)->json('data.id');
    $this->postJson('/api/v1/chat', ['person_id' => $rana->id])->assertJsonPath('data.id', $chat);
    $this->postJson('/api/v1/chat', ['person_id' => $sami->id])->assertStatus(422);

    $key = Str::uuid()->toString();
    $first = $this->postJson("/api/v1/chat/{$chat}/messages", ['key' => $key, 'body' => 'مرحباً، هل ما زال لولو متاحاً؟'])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/chat/{$chat}/messages", ['key' => $key, 'body' => 'مرة ثانية'])->assertCreated()->assertJsonPath('data.id', $first);
    say($chat, ['sticker_id' => $stickers[0]['id']])->assertCreated()->assertJsonPath('data.sticker.name', 'مرحباً');
    say($chat, [])->assertStatus(422);
    $photo = $this->postJson('/api/v1/media', ['collection' => 'chat', 'file' => UploadedFile::fake()->image('cat.jpg', 300, 200)])->assertCreated()->json('data.id');
    $sent = say($chat, ['attachments' => [$photo], 'reply_to_id' => $first])->assertCreated()->json('data');
    expect($sent['photos'])->toHaveCount(1)->and($sent['photos'][0]['url'])->toContain('signature')->and($sent['reply_to']['id'])->toBe($first);

    actAs($rana);
    $this->getJson('/api/v1/chat/unread')->assertJsonPath('data.unread', 1);
    $this->getJson('/api/v1/chat')->assertOk()->assertJsonPath('data.0.unread', 3)->assertJsonPath('data.0.name', $sami->name);
    $this->getJson("/api/v1/chat/{$chat}/messages")->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('data.2.id', $first);
    $this->getJson("/api/v1/chat/{$chat}/messages?after={$first}")->assertOk()->assertJsonCount(2, 'data');
    $this->postJson("/api/v1/chat/{$chat}/read")->assertOk();
    $this->getJson('/api/v1/chat/unread')->assertJsonPath('data.unread', 0);
    $this->deleteJson("/api/v1/chat/messages/{$first}")->assertNotFound();

    actAs($sami);
    expect($this->getJson("/api/v1/chat/{$chat}")->json('data.seen_at'))->not->toBeNull();
    $this->deleteJson("/api/v1/chat/messages/{$first}")->assertOk();
    $this->getJson("/api/v1/chat/{$chat}/messages")->assertJsonPath('data.2.removed', true)->assertJsonPath('data.2.body', null);

    signedIn();
    $this->getJson("/api/v1/chat/{$chat}/messages")->assertNotFound();
    say($chat, ['body' => 'x'])->assertNotFound();
});

it('tells open pages at once, and only the people of the conversation', function (): void {
    config(['broadcasting.default' => 'reverb']);
    Event::fake([LiveEvent::class]);
    signedIn();
    $rana = User::factory()->role(Role::OWNER)->create();
    $chat = $this->postJson('/api/v1/chat', ['person_id' => $rana->id])->json('data.id');
    say($chat, ['body' => 'أهلاً'])->assertCreated();
    $this->postJson("/api/v1/chat/{$chat}/typing")->assertOk();

    $told = Event::dispatched(LiveEvent::class)->map(fn (array $call): array => [$call[0]->broadcastAs(), collect($call[0]->broadcastOn())->map->name->all()]);
    expect($told[0][0])->toBe('message')->and($told[0][1])->toContain("private-person.{$rana->id}")->toHaveCount(2)
        ->and($told->last())->toBe(['typing', ["private-person.{$rana->id}"]]);
});

it('stops blocked people and people who take no messages', function (): void {
    $sami = signedIn();
    $rana = User::factory()->role(Role::OWNER)->create();
    $chat = $this->postJson('/api/v1/chat', ['person_id' => $rana->id])->json('data.id');
    $message = say($chat, ['body' => 'أهلاً'])->json('data.id');

    actAs($rana);
    $this->postJson('/api/v1/me/blocks', ['person_id' => $sami->id])->assertCreated();
    $this->getJson('/api/v1/me/blocks')->assertJsonCount(1, 'data');
    $this->postJson('/api/v1/community/reports', ['type' => 'message', 'id' => $message, 'reason' => 'abuse'])->assertCreated();
    actAs($sami);
    say($chat, ['body' => 'لماذا؟'])->assertForbidden();
    actAs($rana);
    $this->deleteJson("/api/v1/me/blocks/{$sami->id}")->assertOk();
    say($chat, ['body' => 'لا بأس'])->assertCreated();
    $this->patchJson('/api/v1/me', ['preferences' => ['messages' => false]])->assertOk()->assertJsonPath('data.preferences.messages', false);

    signedIn();
    $this->postJson('/api/v1/chat', ['person_id' => $rana->id])->assertForbidden();
    $this->postJson('/api/v1/community/reports', ['type' => 'message', 'id' => $message, 'reason' => 'abuse'])->assertNotFound();

    signedIn(Role::ADMIN);
    $report = $this->getJson('/api/v1/admin/reports')->assertOk()->assertJsonPath('data.0.text', 'أهلاً')->json('data.0.id');
    $this->postJson("/api/v1/admin/reports/{$report}", ['decision' => 'removed'])->assertOk();
    expect(DB::table('chat_messages')->where('id', $message)->value('deleted_at'))->not->toBeNull();
});

it('lets the whole team of a clinic answer its clients, and nobody after they leave', function (): void {
    [$manager, $clerk, $client] = User::factory()->role(Role::OWNER)->count(3)->create();
    $place = Organization::query()->create(['created_by' => $manager->id, 'kind' => OrganizationKind::Clinic, 'name' => 'عيادة الرفق', 'slug' => 'rifq', 'status' => ReviewStatus::Approved]);
    foreach ([[$manager, MemberRole::Manager], [$clerk, MemberRole::Staff]] as [$person, $role]) {
        $place->members()->create(['user_id' => $person->id, 'role' => $role, 'accepted_at' => now()]);
    }

    actAs($client);
    $chat = $this->postJson('/api/v1/chat', ['organization_id' => $place->id])->assertOk()->assertJsonPath('data.name', 'عيادة الرفق')->json('data.id');
    say($chat, ['body' => 'هل عندكم لقاح ثلاثي؟'])->assertCreated();

    actAs($clerk);
    $this->getJson('/api/v1/chat')->assertJsonPath('data.0.name', $client->name)->assertJsonPath('data.0.as_place.name', 'عيادة الرفق');
    $this->getJson("/api/v1/chat?place={$place->id}")->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/chat?place='.Str::uuid())->assertJsonCount(0, 'data');
    say($chat, ['body' => 'نعم، أهلاً بك'])->assertCreated()->assertJsonPath('data.for_place', true);
    actAs($client);
    $this->getJson('/api/v1/chat')->assertJsonPath('data.0.unread', 1);

    $member = $place->members()->where('user_id', $clerk->id)->sole();
    $member->update(['abilities' => ['desk']]);
    actAs($clerk);
    $this->getJson('/api/v1/chat')->assertJsonCount(0, 'data');
    $member->update(['abilities' => ['chat']]);
    $this->getJson('/api/v1/chat')->assertJsonCount(1, 'data')->assertJsonPath('data.0.unread', 0);

    $member->delete();
    actAs($clerk);
    $this->getJson('/api/v1/chat')->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/chat/{$chat}/messages")->assertNotFound();
    $this->postJson('/api/v1/chat', ['organization_id' => $place->id, 'person_id' => $client->id, 'as_place' => true])->assertNotFound();
    actAs($manager);
    $this->postJson('/api/v1/chat', ['organization_id' => $place->id, 'person_id' => $client->id, 'as_place' => true])->assertOk()->assertJsonPath('data.id', $chat);
});
