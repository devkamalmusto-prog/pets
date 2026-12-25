<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Modules\Geo\Domain\HasAddress;
use Modules\Media\Domain\Media;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Concerns\SoftDeletesWithActor;
use Modules\Shared\Domain\Contracts\Reportable;

/**
 * @property string $id
 * @property string $role_id
 * @property string $name
 * @property string $slug
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $bio
 * @property string $password
 * @property UserStatus $status
 * @property string $locale
 * @property string|null $avatar_id
 * @property int $followers_count
 * @property string|null $emergency_contact_name
 * @property string|null $emergency_contact_phone
 * @property array<string, bool>|null $settings
 * @property CarbonImmutable|null $verified_at
 * @property CarbonImmutable|null $last_seen_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Role $role
 * @property-read Media|null $avatar
 */
final class User extends Authenticatable implements Reportable
{
    /** @use HasFactory<Factory<self>> */
    use Audited, HasAddress, HasApiTokens, HasFactory, HasUuids, Notifiable, SoftDeletesWithActor;

    protected $guarded = ['id', 'deleted_at', 'deleted_by'];

    protected $hidden = ['password', 'last_seen_at'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => UserStatus::class,
            'settings' => 'array',
            'verified_at' => 'immutable_datetime',
            'last_seen_at' => 'immutable_datetime',
        ];
    }

    /** Where this person hears from us first. */
    public function login(): Login
    {
        return Login::parse((string) ($this->email ?? $this->phone));
    }

    /** Notifications by email can be switched off. Push messages follow the device: each one agrees by itself. */
    public function wantsMail(): bool
    {
        return $this->email !== null && ($this->settings['mail'] ?? true);
    }

    public function reportedText(): string
    {
        return $this->name;
    }

    public function isSeenBy(string $userId): bool
    {
        return true;
    }

    /** The account is locked and every device is signed out. The team can open it again. */
    public function takeDown(): void
    {
        $this->update(['status' => UserStatus::Suspended]);
        $this->tokens()->delete();
    }

    /** New conversations from people who never wrote before. Old ones go on. */
    public function takesMessages(): bool
    {
        return $this->settings['messages'] ?? true;
    }

    public function holds(string $permission): bool
    {
        return in_array($permission, $this->role->permissions, true);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @return BelongsTo<Media, $this> */
    public function avatar(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
