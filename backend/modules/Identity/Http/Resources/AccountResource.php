<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Geo\Http\AddressResource;
use Modules\Identity\Domain\User;
use Modules\Media\Http\MediaResource;

/**
 * The signed-in person's own account, or an account opened by an admin.
 *
 * @property User $resource
 */
final class AccountResource extends JsonResource
{
    public const array RELATIONS = ['role', 'avatar', 'governorate', 'city'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $user = $this->resource;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'slug' => $user->slug,
            'email' => $user->email,
            'phone' => $user->phone,
            'bio' => $user->bio,
            'avatar' => MediaResource::of($user->avatar),
            'emergency_contact_name' => $user->emergency_contact_name,
            'emergency_contact_phone' => $user->emergency_contact_phone,
            'address' => new AddressResource($user),
            'role' => ['id' => $user->role->id, 'key' => $user->role->key, 'name' => (string) $user->role->name],
            'permissions' => $user->role->permissions,
            'status' => $user->status,
            'locale' => $user->locale,
            'verified' => $user->verified_at !== null,
            'preferences' => ['mail' => $user->settings['mail'] ?? true, 'messages' => $user->takesMessages()],
            'created_at' => $user->created_at,
            'deleted_at' => $user->deleted_at,
        ];
    }
}
