<?php

declare(strict_types=1);

namespace Modules\Ratings\Application;

use Illuminate\Support\Facades\DB;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Ratings\Domain\Rating;
use Modules\Shared\Domain\Contracts\Rated;
use Modules\Shared\Domain\Model;

/** Writes a rating and moves the totals of what was rated, in one transaction. */
final class RateSubject
{
    public function __construct(private readonly Notify $notify) {}

    /** Rating the same visit again replaces the first opinion. */
    public function handle(User $author, Model&Rated $subject, Model $about, int $stars, ?string $words): Rating
    {
        $rating = DB::transaction(function () use ($author, $subject, $about, $stars, $words): Rating {
            $rating = Rating::query()->lockForUpdate()->firstOrNew(['about_type' => $about->getMorphClass(), 'about_id' => $about->id]);
            $before = $rating->exists ? $rating->stars : 0;
            $rating->fill([
                'author_id' => $author->id, 'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->id, 'stars' => $stars, 'words' => $words,
            ])->save();
            $this->shift($subject, $stars - $before, $before === 0 ? 1 : 0);

            return $rating;
        });

        $people = User::query()->whereKey($subject->ratedPeople())->get();
        $this->notify->handle($people, 'ratings::notifications.rated', ['name' => $author->name, 'stars' => $stars], $subject->ratingsLink(), 'star');

        return $rating;
    }

    /** Moderation takes a rating away, or brings it back, together with its stars. */
    public function show(Rating $rating, bool $visible): void
    {
        DB::transaction(function () use ($rating, $visible): void {
            $visible ? $rating->restore() : $rating->delete();
            $subject = $rating->subject;
            if ($subject instanceof Model && $subject instanceof Rated) {
                $this->shift($subject, $visible ? $rating->stars : -$rating->stars, $visible ? 1 : -1);
            }
        });
    }

    private function shift(Model&Rated $subject, int $stars, int $count): void
    {
        $subject->newQuery()->whereKey($subject->id)->toBase()->incrementEach(['rating_sum' => $stars, 'ratings_count' => $count]);
        // Whoever listens to the model, such as the search, learns the new average.
        $subject->refresh()->touch();
    }
}
