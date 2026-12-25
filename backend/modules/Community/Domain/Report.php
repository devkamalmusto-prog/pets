<?php

declare(strict_types=1);

namespace Modules\Community\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Model;

/**
 * @property string $reporter_id
 * @property string $subject_type
 * @property string $subject_id
 * @property string $reason
 * @property string|null $note
 * @property string $status
 * @property-read User $reporter
 * @property-read Model|null $subject what was reported, always a Reportable
 */
final class Report extends Model
{
    public const array SUBJECTS = ['post', 'comment', 'message', 'user'];

    public const array REASONS = ['spam', 'abuse', 'cruelty', 'sale', 'other'];

    protected $table = 'content_reports';

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<\Illuminate\Database\Eloquent\Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
