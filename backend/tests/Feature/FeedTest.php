<?php

use Illuminate\Support\Facades\DB;
use Modules\Community\Domain\Post;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Search\Infrastructure\Database\Seeders\SynonymSeeder;

function writes(User $author, string $body, array $with = []): string
{
    actAs($author);

    return test()->postJson('/api/v1/community/posts', ['body' => $body, ...$with])->assertCreated()->json('data.id');
}

/** @return list<string> */
function feedOf(string $query = 'sort=for_you'): array
{
    return array_column(test()->getJson("/api/v1/public/feed?{$query}")->assertOk()->json('data'), 'id');
}

it('puts followed, related and fresh posts first, and seen ones last', function (): void {
    [$reader, $friend, $stranger] = User::factory()->role(Role::OWNER)->count(3)->create();
    pet($reader);
    $cats = writes($stranger, 'صورة قطتي', ['pet_ids' => [pet($stranger)->id]]);
    $followed = writes($friend, 'كلام صديق');
    $plain = writes($stranger, 'كلام عابر');
    $old = writes($friend, 'كلام قديم');
    Post::query()->whereKey($old)->toBase()->update(['created_at' => now()->subDays(20)]);

    actAs($reader);
    $this->postJson('/api/v1/community/follow', ['type' => 'user', 'id' => $friend->id])->assertOk();
    $feed = feedOf();
    expect($feed)->toHaveCount(4)->and($feed[0])->toBe($followed)->and(array_search($cats, $feed, true))->toBeLessThan(array_search($plain, $feed, true));

    $this->postJson('/api/v1/community/seen', ['ids' => [$followed]])->assertOk();
    $this->travel(1)->minutes();
    expect(feedOf()[0])->toBe($cats);

    // Pages join without gaps or repeats, although something new was written in between.
    $first = $this->getJson('/api/v1/public/feed?sort=for_you&per_page=2')->json();
    $this->travel(1)->seconds();
    writes($stranger, 'خبر جديد');
    actAs($reader);
    $second = $this->getJson('/api/v1/public/feed?sort=for_you&per_page=2&cursor='.$first['meta']['next_cursor'])->assertOk()->json();
    expect(array_unique([...array_column($first['data'], 'id'), ...array_column($second['data'], 'id')]))->toHaveCount(4)->and($second['meta']['next_cursor'])->toBeNull();
});

it('keeps one author from filling the page', function (): void {
    [$loud, $quiet] = User::factory()->role(Role::OWNER)->count(2)->create();
    $calm = writes($quiet, 'منشور هادئ');
    foreach (range(1, 5) as $n) {
        writes($loud, "منشور {$n}");
    }
    expect(array_search($calm, feedOf(), true))->toBeLessThan(2);
});

it('filters by tag, words, photos, place and saved, and hides what the reader hid', function (): void {
    $this->seed(SynonymSeeder::class);
    [$reader, $author] = User::factory()->role(Role::OWNER)->count(2)->create();
    $tagged = writes($author, 'أول يوم لنا معاً #قطط_حلب');
    $other = writes($author, 'بسة ضائعة في الحي');

    actAs($reader);
    expect(feedOf('tag='.urlencode('قطط_حلب')))->toBe([$tagged])->and(feedOf('q='.urlencode('قطة')))->toContain($other)->and(feedOf('photos=1'))->toBe([]);
    $this->getJson('/api/v1/public/post-tags')->assertOk()->assertJsonPath('data.0.posts', 1);
    $this->postJson("/api/v1/community/posts/{$tagged}/save")->assertOk()->assertJsonPath('data.saved', true);
    expect(feedOf('saved=1'))->toBe([$tagged]);
    $this->postJson("/api/v1/community/posts/{$other}/hide")->assertOk();
    expect(feedOf('sort=latest'))->toBe([$tagged]);
    $this->deleteJson("/api/v1/community/posts/{$other}/hide")->assertOk();
    $this->postJson('/api/v1/me/blocks', ['person_id' => $author->id])->assertCreated();
    expect(feedOf('sort=latest'))->toBe([])->and(feedOf())->toBe([]);
    $this->getJson('/api/v1/community/people?q='.urlencode($author->name))->assertOk()->assertJsonMissing(['id' => $author->id]);
});

it('gathers likes and follows into one line and tells who answered', function (): void {
    [$author, $one, $two] = User::factory()->role(Role::OWNER)->count(3)->create();
    $post = writes($author, 'منشور محبوب');
    foreach ([$one, $two] as $person) {
        actAs($person);
        $this->postJson("/api/v1/community/posts/{$post}/react")->assertOk();
        $this->postJson('/api/v1/community/follow', ['type' => 'user', 'id' => $author->id])->assertOk();
    }
    $lines = DB::table('notifications')->where('notifiable_id', $author->id)->pluck('data')->map(fn (string $data): array => json_decode($data, true))->keyBy('key');
    expect($lines)->toHaveCount(2)->and($lines['community::notifications.liked_many']['params'])->toMatchArray(['person' => $two->name, 'count' => 1])
        ->and($lines['community::notifications.followed_many']['params']['count'])->toBe(1);

    actAs($one);
    $comment = $this->postJson("/api/v1/community/posts/{$post}/comments", ['body' => 'جميل'])->assertCreated()->json('data.id');
    actAs($two);
    $reply = $this->postJson("/api/v1/community/posts/{$post}/comments", ['body' => 'فعلاً', 'parent_id' => $comment])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/community/posts/{$post}/comments", ['body' => 'x', 'parent_id' => $reply])->assertStatus(422);
    expect($one->notifications()->sole()->data['key'])->toBe('community::notifications.replied');
    $this->getJson("/api/v1/public/posts/{$post}/comments")->assertJsonCount(1, 'data')->assertJsonPath('data.0.replies.0.id', $reply);
    $this->getJson('/api/v1/community/people?list=following')->assertJsonPath('data.0.id', $author->id);
});

it('finds places by what they offer and how they are rated', function (): void {
    $this->seed(SynonymSeeder::class);
    $vet = vet();
    $profile = DB::table('vet_profiles')->where('user_id', $vet->id);
    $profile->update(['rating_sum' => 9, 'ratings_count' => 2]);
    $this->artisan('search:rebuild');

    $this->getJson('/api/v1/public/vets?rating=4')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/public/vets?rating=5')->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/public/vets?bookable=1')->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/public/search?rating=4&sort=rating&q='.urlencode('دكتور'))->assertOk()->assertJsonPath('data.0.rating', 4.5);
    $this->getJson('/api/v1/public/search?marks[]=bookable')->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/public/organizations?open_now=1&sort=rating')->assertOk();
    $this->getJson('/api/v1/public/pets?age=young&q='.urlencode('بسة'))->assertOk();
});
