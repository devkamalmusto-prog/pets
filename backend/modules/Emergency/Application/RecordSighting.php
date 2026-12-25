<?php

declare(strict_types=1);

namespace Modules\Emergency\Application;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Emergency\Domain\LostAlert;
use Modules\Emergency\Domain\Sighting;
use Modules\Identity\Application\Notify;
use Modules\Media\Application\AttachMedia;
use Modules\Pets\Domain\PetSpotted;

final class RecordSighting
{
    public function __construct(private readonly Notify $notify, private readonly AttachMedia $attach) {}

    /** @param array<string, mixed> $fields */
    public function handle(LostAlert $alert, array $fields, string $source): Sighting
    {
        $sighting = DB::transaction(function () use ($alert, $fields, $source): Sighting {
            $sighting = Sighting::query()->create([...Arr::except($fields, 'attachments'), 'alert_id' => $alert->id, 'source' => $source])->refresh();
            $this->attach->handle($sighting, $fields['attachments'] ?? []);

            return $sighting;
        });
        $this->notify->handle($alert->pet->owner, 'emergency::notifications.sighted', ['pet' => $alert->pet->name], "/app/pets/{$alert->pet_id}/lost", 'map-pin');

        return $sighting;
    }

    /** Someone scanned the tag and shared a location. The owner hears about it even before reporting the pet lost. */
    public function fromScan(PetSpotted $event): void
    {
        $alert = LostAlert::query()->active()->where('pet_id', $event->pet->id)->with('pet.owner')->first();

        if ($alert !== null) {
            $this->handle($alert, ['location' => $event->location, 'phone' => $event->phone, 'note' => $event->note, 'seen_at' => now()], 'scan');

            return;
        }

        $map = "https://www.google.com/maps?q={$event->location->lat},{$event->location->lng}";
        $this->notify->handle($event->pet->owner, 'pets::notifications.spotted', ['pet' => $event->pet->name], $map, 'map-pin');
    }
}
