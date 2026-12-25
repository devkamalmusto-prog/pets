<?php

declare(strict_types=1);

namespace Modules\Community\Application;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Community\Domain\Post;
use Modules\Directory\Application\OrganizationAccess;
use Modules\Directory\Domain\WorkAbility;
use Modules\Identity\Domain\User;
use Modules\Media\Application\AttachMedia;

final class PublishPost
{
    private const array LINKS = ['pet_ids', 'attachments'];

    public function __construct(private readonly AttachMedia $attach, private readonly OrganizationAccess $organizations) {}

    /** @param array<string, mixed> $fields */
    public function handle(User $author, array $fields, ?Post $post = null): Post
    {
        if (isset($fields['organization_id'])) {
            $this->organizations->represented($author, $fields['organization_id'], WorkAbility::Posts);
        }

        return DB::transaction(function () use ($author, $fields, $post): Post {
            $post ??= new Post(['author_id' => $author->id]);
            $post->fill([...Arr::except($fields, self::LINKS), 'tags' => PostTags::in($fields['body'])])->save();

            if (array_key_exists('pet_ids', $fields)) {
                $post->pets()->sync($fields['pet_ids'] ?? []);
            }
            $this->attach->handle($post, $fields['attachments'] ?? []);

            return $post->refresh();
        });
    }
}
