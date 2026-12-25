<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Concerns;

/**
 * @property int $rating_sum
 * @property int $ratings_count
 */
trait HasRating
{
    /** @return array{stars: float, count: int}|null null until someone rated it */
    public function rating(): ?array
    {
        return $this->ratings_count > 0 ? ['stars' => round($this->rating_sum / $this->ratings_count, 1), 'count' => $this->ratings_count] : null;
    }
}
