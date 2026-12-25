<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Contracts;

/**
 * Something people rate after they used it. Its table keeps the sum and the count, so a list never adds up rows.
 *
 * @property int $rating_sum
 * @property int $ratings_count
 */
interface Rated
{
    /** The page where the ratings are read. */
    public function ratingsLink(): string;

    public function mayAnswerRatings(string $userId): bool;

    /** @return list<string> ids of the people who are told about a new rating */
    public function ratedPeople(): array;
}
