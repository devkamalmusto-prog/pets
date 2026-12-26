<?php

declare(strict_types=1);

namespace Modules\Health\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Modules\Health\Domain\Appointment;
use Modules\Health\Domain\Medicine;
use Modules\Health\Domain\Reminder;
use Modules\Identity\Application\Notify;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Application\Settings\Settings;

final class SendReminders extends Command
{
    protected $signature = 'care:remind';

    protected $description = 'Tell owners about appointments in the coming week';

    public function handle(Notify $notify, Settings $settings): int
    {
        $this->routines($notify, $settings->int('visits.remind_days'));
        $this->appointments($notify);
        $this->medicines($notify);

        return self::SUCCESS;
    }

    private function routines(Notify $notify, int $days): void
    {
        Reminder::query()
            ->whereNull('notified_at')
            ->where('due_on', '<=', today()->addDays($days))
            ->whereHas('pet')
            ->with(['pet.owner', 'protocol'])
            ->lazyById(200)
            ->each(function (Reminder $reminder) use ($notify): void {
                $owner = $reminder->pet->owner;
                $title = $reminder->protocol ? $reminder->protocol->name->in($owner->locale) : (string) $reminder->title;
                $notify->handle($owner, 'health::notifications.due', [
                    'pet' => $reminder->pet->name, 'title' => $title, 'date' => $reminder->due_on->toDateString(),
                ], "/app/pets/{$reminder->pet_id}", $reminder->kind->icon());
                $reminder->update(['notified_at' => now()]);
            });
    }

    /** The day before a booked visit, for the owner and for the vet who booked it. */
    private function appointments(Notify $notify): void
    {
        Appointment::query()->open()
            ->whereNull('reminded_at')
            ->whereBetween('starts_at', [now(), now()->addHours(36)])
            ->whereHas('pet')
            ->with(['pet.owner', 'vet.user'])
            ->lazyById(200)
            ->each(function (Appointment $appointment) use ($notify): void {
                $facts = ['pet' => $appointment->pet->name, 'title' => $appointment->title, 'date' => $appointment->starts_at->toDateString()];
                $notify->handle($appointment->pet->owner, 'health::notifications.due', $facts, "/app/pets/{$appointment->pet_id}", $appointment->kind->icon());
                if ($appointment->vet !== null) {
                    $notify->handle($appointment->vet->user, 'health::notifications.due', $facts, '/vet', $appointment->kind->icon());
                }
                $appointment->update(['reminded_at' => now()]);
            });
    }

    /** One line a day for each pet that takes something. */
    private function medicines(Notify $notify): void
    {
        Pet::query()
            ->whereIn('id', Medicine::query()->current()->where('starts_on', '<=', today())->select('pet_id'))
            ->with('owner')
            ->chunkById(200, function (Collection $pets) use ($notify): void {
                $names = Medicine::query()->current()->where('starts_on', '<=', today())->whereIn('pet_id', $pets->modelKeys())->get(['pet_id', 'name'])->groupBy('pet_id');
                foreach ($pets as $pet) {
                    $list = $names->get($pet->id)?->pluck('name')->join(__('shared::messages.comma', locale: $pet->owner->locale));
                    $notify->handle($pet->owner, 'health::notifications.medicines', ['pet' => $pet->name, 'list' => (string) $list], "/app/pets/{$pet->id}", 'pill');
                }
            });
    }
}
