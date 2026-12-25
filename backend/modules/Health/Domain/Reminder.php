<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Model;

/**
 * The answer to "what's next?" for one pet, worked out ahead of time so that lists only read it.
 *
 * @property string $pet_id
 * @property string $source
 * @property string|null $protocol_id
 * @property string|null $record_id
 * @property RecordKind $kind
 * @property string|null $title
 * @property CarbonImmutable $due_on
 * @property bool $is_mandatory
 * @property CarbonImmutable|null $notified_at
 * @property-read Pet $pet
 * @property-read Protocol|null $protocol
 */
final class Reminder extends Model
{
    protected $table = 'pet_reminders';

    protected function casts(): array
    {
        return ['kind' => RecordKind::class, 'due_on' => 'immutable_date', 'is_mandatory' => 'boolean', 'notified_at' => 'immutable_datetime'];
    }

    public function text(): string
    {
        return $this->protocol ? (string) $this->protocol->name : (string) $this->title;
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /** @return BelongsTo<Protocol, $this> */
    public function protocol(): BelongsTo
    {
        return $this->belongsTo(Protocol::class);
    }
}
