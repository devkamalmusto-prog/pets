<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * @property string $key
 * @property TranslatedText $name
 * @property list<string> $permissions
 */
final class Role extends Model implements HasDependents
{
    use Audited;

    public const string OWNER = 'owner';

    public const string VET = 'vet';

    public const string MODERATOR = 'moderator';

    public const string ADMIN = 'admin';

    protected function casts(): array
    {
        return ['name' => TranslatedText::class, 'permissions' => 'array'];
    }

    public function dependents(): array
    {
        return ['users'];
    }

    public static function idOf(string $key): string
    {
        return (string) self::query()->where('key', $key)->sole(['id'])->id;
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
