<?php

declare(strict_types=1);

namespace Modules\Health\Application;

use Modules\Health\Domain\MedicalRecord;
use Modules\Health\Domain\Medicine;
use Modules\Health\Domain\PetDoctor;
use Modules\Health\Domain\RecordKind;
use Modules\Health\Domain\Reminder;
use Modules\Pets\Application\Contracts\CardSection;
use Modules\Pets\Domain\CardAudience;
use Modules\Pets\Domain\Pet;

final class HealthCardSection implements CardSection
{
    public function key(): string
    {
        return 'health';
    }

    public function build(Pet $pet, CardAudience $audience, bool $mayShowHealth): ?array
    {
        if (! $mayShowHealth) {
            return null;
        }

        $vaccines = MedicalRecord::query()->where('pet_id', $pet->id)->where('kind', RecordKind::Vaccine)
            ->with('protocol')->orderByDesc('recorded_on')->limit(20)->get()
            ->unique(fn (MedicalRecord $record): string => $record->protocol_id ?? $record->title)->take(6);

        $section = [
            'vaccines' => $vaccines->map(fn (MedicalRecord $record): array => [
                'title' => $record->protocol ? (string) $record->protocol->name : $record->title,
                'recorded_on' => $record->recorded_on->toDateString(),
                'verified' => $record->isSealed(),
            ])->values(),
        ];

        if ($audience === CardAudience::Caretaker || $audience === CardAudience::Emergency) {
            $doctor = PetDoctor::query()->where('pet_id', $pet->id)->orderByDesc('is_primary')->orderByDesc('last_visit_on')->first();
            $section['doctor'] = $doctor ? ['name' => $doctor->name, 'clinic' => $doctor->clinic_name, 'phone' => $doctor->phone] : null;
        }
        if ($audience === CardAudience::Caretaker) {
            $section['medicines'] = Medicine::query()->current()->where('pet_id', $pet->id)->orderBy('id')->limit(15)->get()
                ->map(fn (Medicine $medicine): array => $medicine->only(['name', 'dose', 'times_per_day', 'instructions']));
            $section['next'] = Reminder::query()->where('pet_id', $pet->id)->with('protocol')->orderBy('due_on')->limit(5)->get()
                ->map(fn (Reminder $reminder): array => ['title' => $reminder->text(), 'due_on' => $reminder->due_on->toDateString()]);
        }

        return $section;
    }
}
