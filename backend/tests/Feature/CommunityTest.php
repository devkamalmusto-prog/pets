<?php

declare(strict_types=1);

use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;

it('publishes, likes, comments, and keeps the counters right', function () {
    $author = signedIn();
    $pet = pet($author);
    $post = $this->postJson('api/v1/community/posts', ['body' => 'لوزة تنام على لوحة المفاتيح', 'pet_ids' => [$pet->id]])->assertCreated()->json('data');

    $reader = signedIn();
    $this->postJson("api/v1/community/posts/{$post['id']}/react")->assertJsonPath('data.reacted', true)->assertJsonPath('data.reactions_count', 1);
    $this->getJson('api/v1/public/feed')->assertJsonPath('data.0.reacted', true)->assertJsonPath('data.0.pets.0.id', $pet->id);
    $this->postJson("api/v1/community/posts/{$post['id']}/react")->assertJsonPath('data.reactions_count', 0);
    $comment = $this->postJson("api/v1/community/posts/{$post['id']}/comments", ['body' => 'ما أجملها'])->assertCreated()->json('data.id');
    $this->getJson("api/v1/public/posts/{$post['id']}")->assertJsonPath('data.comments_count', 1);
    $this->deleteJson("api/v1/community/comments/{$comment}")->assertOk();
    $this->getJson("api/v1/public/posts/{$post['id']}/comments")->assertJsonCount(0, 'data');
    $this->deleteJson("api/v1/community/posts/{$post['id']}")->assertNotFound();
    // One line for the like, one for the comment.
    expect($author->notifications()->count())->toBe(2)->and($reader->id)->not->toBe($author->id);
});

it('shows followers-only posts to followers alone', function () {
    $author = signedIn();
    $this->postJson('api/v1/community/posts', ['body' => 'للمتابعين فقط', 'visibility' => 'followers'])->assertCreated();
    signedIn();
    $this->getJson('api/v1/public/feed')->assertJsonCount(0, 'data');
    $this->postJson('api/v1/community/follow', ['type' => 'user', 'id' => $author->id])->assertJsonPath('data.following', true);
    $this->getJson('api/v1/public/feed?following=1')->assertJsonCount(1, 'data');
    $this->getJson("api/v1/public/people/{$author->slug}")->assertJsonPath('data.followers_count', 1);
    $this->getJson('api/v1/community/following')->assertJsonPath('data.user.0', $author->id);
});

it('refuses other people’s pets and unverified writers', function () {
    $pet = pet(User::factory()->create());
    signedIn();
    $this->postJson('api/v1/community/posts', ['body' => 'منشور', 'pet_ids' => [$pet->id]])->assertUnprocessable()->assertJsonValidationErrorFor('pet_ids');
    signedIn(with: ['verified_at' => null]);
    $this->postJson('api/v1/community/posts', ['body' => 'منشور'])->assertForbidden();
});

it('runs groups and lets moderators act on reports', function () {
    $author = signedIn();
    $group = $this->postJson('api/v1/community/groups', ['name' => 'محبو قطط دمشق', 'species_id' => species('cat')])->assertCreated()->assertJsonPath('data.members_count', 1)->json('data');
    $post = $this->postJson('api/v1/community/posts', ['body' => 'إعلان مزعج', 'group_id' => $group['id']])->assertCreated()->json('data');
    $this->getJson("api/v1/public/feed?group={$group['slug']}")->assertJsonCount(1, 'data');

    signedIn();
    $this->postJson('api/v1/community/posts', ['body' => 'لست عضواً', 'group_id' => $group['id']])->assertUnprocessable();
    $this->postJson('api/v1/community/reports', ['type' => 'post', 'id' => $post['id'], 'reason' => 'spam'])->assertCreated();

    signedIn(Role::MODERATOR);
    $report = $this->getJson('api/v1/admin/reports')->assertOk()->assertJsonPath('data.0.text', 'إعلان مزعج')->json('data.0.id');
    $this->postJson("api/v1/admin/reports/{$report}", ['decision' => 'removed'])->assertOk();
    $this->getJson("api/v1/public/posts/{$post['id']}")->assertNotFound();
    actAs($author);
    $this->getJson('api/v1/community/posts/mine?trashed=1')->assertJsonCount(1, 'data');
});
