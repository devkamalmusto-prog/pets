<?php

declare(strict_types=1);

namespace Modules\Health\Application;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Modules\Health\Domain\MedicalRecord;
use Modules\Health\Domain\Protocol;
use Modules\Health\Domain\Reminder;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetStatus;

/**
 * Works out what comes next for a pet. A routine is due when its last dose expires, or, if it was never given,
 * when the pet reaches the right age. A date written on a record always wins.
 */
final class RefreshCarePlan implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(private readonly string $petId) {}

    public function uniqueId(): string
    {
        return $this->petId;
    }

    public function handle(): void
    {
        $pet = Pet::query()->find($this->petId);
        $plan = $pet === null || $pet->status === PetStatus::Memorial ? [] : [...$this->routines($pet), ...$this->appointments($pet)];

        DB::transaction(function () use ($plan): void {
            Reminder::query()->where('pet_id', $this->petId)->whereNotIn('source', array_keys($plan))->forceDelete();

            foreach ($plan as $source => $fields) {
                $reminder = Reminder::query()->firstOrNew(['pet_id' => $this->petId, 'source' => $source]);
                $reminder->fill($fields);
                if ($reminder->isDirty('due_on')) {
                    $reminder->notified_at = null;
                }
                $reminder->save();
            }
        });
    }

    /** @return array<string, array<string, mixed>> */
    private function routines(Pet $pet): array
    {
        $last = MedicalRecord::query()->where('pet_id', $pet->id)->whereNotNull('protocol_id')
            ->orderBy('recorded_on')->orderBy('id')->get(['id', 'protocol_id', 'recorded_on', 'next_due_on'])->keyBy('protocol_id');

        $plan = [];
        foreach (Protocol::query()->where('species_id', $pet->species_id)->get() as $protocol) {
            $due = $this->due($pet, $protocol, $last->get($protocol->id));
            if ($due !== null) {
                $plan["protocol:{$protocol->id}"] = [
                    'protocol_id' => $protocol->id,
                    'record_id' => null,
                    'kind' => $protocol->kind,
                    'due_on' => $due->startOfDay(),
                    'is_mandatory' => $protocol->is_mandatory,
                ];
            }
        }

        return $plan;
    }

    private function due(Pet $pet, Protocol $protocol, ?MedicalRecord $last): ?CarbonImmutable
    {
        if ($last !== null) {
            return $last->next_due_on ?? ($protocol->repeat_days ? $last->recorded_on->addDays($protocol->repeat_days) : null);
        }

        $rightAge = $pet->birth_date?->addWeeks($protocol->min_age_weeks);

        return $rightAge?->gt($pet->created_at) ? $rightAge : $pet->created_at;
    }

    /**
     * Follow-ups set on visits and other records that no routine covers. The latest record of a kind closes older ones.
     *
     * @return array<string, array<string, mixed>>
     */
    private function appointments(Pet $pet): array
    {
        $latest = MedicalRecord::query()->where('pet_id', $pet->id)->whereNull('protocol_id')
            ->orderBy('recorded_on')->orderBy('id')->get(['id', 'kind', 'title', 'next_due_on'])->keyBy(fn (MedicalRecord $record): string => $record->kind->value);

        $plan = [];
        foreach ($latest as $record) {
            if ($record->next_due_on !== null) {
                $plan["record:{$record->id}"] = [
                    'protocol_id' => null,
                    'record_id' => $record->id,
                    'kind' => $record->kind,
                    'title' => $record->title,
                    'due_on' => $record->next_due_on,
                    'is_mandatory' => false,
                ];
            }
        }

        return $plan;
    }
}
