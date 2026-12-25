<?php

declare(strict_types=1);

namespace Modules\Search\Application;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Search\Domain\SearchDocument;
use Modules\Search\Domain\SearchEntry;
use Modules\Shared\Application\TextNormalizer;

final class IndexRecord implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public function __construct(private readonly string $type, private readonly string $id) {}

    public function handle(): void
    {
        /** @var class-string<Model> $model */
        $model = Relation::getMorphedModel($this->type);
        $record = $model::query()->find($this->id);
        $entry = $record !== null && method_exists($record, 'searchEntry') ? $record->searchEntry() : null;

        $entry instanceof SearchEntry ? $this->put($entry) : $this->remove();
    }

    private function put(SearchEntry $entry): void
    {
        SearchDocument::query()->updateOrCreate(['type' => $this->type, 'entity_id' => $this->id], [
            'title' => mb_substr($entry->title, 0, 160),
            'subtitle' => $entry->subtitle === null ? null : mb_substr($entry->subtitle, 0, 200),
            'link' => $entry->link,
            'icon' => $entry->icon,
            'image_id' => $entry->imageId,
            'species_id' => $entry->speciesId,
            'breed_id' => $entry->breedId,
            'marks' => array_values(array_filter($entry->marks)),
            'rating' => $entry->rating,
            'born_at' => $entry->at ?? now(),
            'governorate_id' => $entry->governorateId,
            'city_id' => $entry->cityId,
            'location' => $entry->location,
            'is_verified' => $entry->verified,
            'normalized' => TextNormalizer::normalize(implode(' ', array_filter([$entry->title, $entry->subtitle, ...$entry->words]))),
        ]);
    }

    private function remove(): void
    {
        SearchDocument::query()->where('type', $this->type)->where('entity_id', $this->id)->forceDelete();
    }
}
