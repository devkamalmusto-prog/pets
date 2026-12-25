<?php

declare(strict_types=1);

namespace Modules\Chat\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Directory\Domain\Organization;
use Modules\Shared\Domain\Model;

/**
 * Two people talking, or a person talking to a place whose whole team answers.
 *
 * @property string $key one conversation for each pair
 * @property string|null $organization_id
 * @property string|null $last_message_id
 * @property CarbonImmutable|null $last_at
 * @property-read Collection<int, Participant> $participants
 * @property-read Organization|null $organization
 * @property-read Message|null $lastMessage
 */
final class Conversation extends Model
{
    protected function casts(): array
    {
        return ['last_at' => 'immutable_datetime'];
    }

    /** @return HasMany<Participant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /** @return list<string> */
    public function people(): array
    {
        return array_values($this->participants()->get(['id', 'user_id'])->map(static fn (Participant $one): string => $one->user_id)->all());
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Message, $this> */
    public function lastMessage(): BelongsTo
    {
        return $this->belongsTo(Message::class)->withTrashed();
    }
}
