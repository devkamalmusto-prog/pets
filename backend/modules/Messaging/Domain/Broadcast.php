<?php

declare(strict_types=1);

namespace Modules\Messaging\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Geo\Domain\Governorate;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Casts\AsTranslatedText;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * A message the team writes to many people at once.
 *
 * @property string $id
 * @property string $author_id
 * @property TranslatedText $text
 * @property string $link
 * @property bool $push
 * @property bool $mail
 * @property string|null $role_id
 * @property string|null $governorate_id
 * @property int $people_count
 * @property int $pushed_count
 * @property bool $finished
 * @property-read User $author
 * @property-read Role|null $role
 * @property-read Governorate|null $governorate
 */
final class Broadcast extends Model
{
    use Audited;

    protected function casts(): array
    {
        return ['text' => AsTranslatedText::class, 'push' => 'boolean', 'mail' => 'boolean', 'finished' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @return BelongsTo<Governorate, $this> */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }
}
