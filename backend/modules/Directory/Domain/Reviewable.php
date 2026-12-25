<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * A profile that an admin checks before the public sees it.
 *
 * @property ReviewStatus $status
 * @property string|null $review_note
 */
trait Reviewable
{
    protected function initializeReviewable(): void
    {
        $this->mergeCasts(['status' => ReviewStatus::class, 'reviewed_at' => 'immutable_datetime']);
    }

    public function isApproved(): bool
    {
        return $this->status === ReviewStatus::Approved;
    }

    public function review(ReviewStatus $decision, ?string $note): void
    {
        $this->update(['status' => $decision, 'review_note' => $note, 'reviewed_at' => now()]);
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), ReviewStatus::Approved);
    }
}
