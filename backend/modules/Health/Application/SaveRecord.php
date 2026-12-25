<?php

declare(strict_types=1);

namespace Modules\Health\Application;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Directory\Domain\VetProfile;
use Modules\Health\Domain\CareChanged;
use Modules\Health\Domain\MedicalRecord;
use Modules\Health\Domain\PetDoctor;
use Modules\Identity\Domain\User;
use Modules\Media\Application\AttachMedia;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\BusinessException;

final class SaveRecord
{
    private const array DOCTOR_FIELDS = ['doctor_name', 'clinic_name', 'doctor_phone'];

    public function __construct(private readonly AttachMedia $attach) {}

    /**
     * What an owner writes down themselves. The doctor is remembered for next time.
     *
     * @param  array<string, mixed>  $fields
     */
    public function byOwner(Pet $pet, User $author, array $fields, ?MedicalRecord $record = null): MedicalRecord
    {
        return $this->write($pet, $fields, $record ?? new MedicalRecord(['author_id' => $author->id]), function () use ($pet, $fields): ?PetDoctor {
            if (isset($fields['doctor_id'])) {
                return PetDoctor::query()->where('pet_id', $pet->id)->whereKey($fields['doctor_id'])->firstOrFail();
            }

            return isset($fields['doctor_name'])
                ? PetDoctor::query()->firstOrCreate(['pet_id' => $pet->id, 'name' => $fields['doctor_name']], [
                    'clinic_name' => $fields['clinic_name'] ?? null,
                    'phone' => $fields['doctor_phone'] ?? null,
                ])
                : null;
        });
    }

    /**
     * A vet's record is sealed the moment it is saved. A correction is a new record that points at the old one.
     *
     * @param  array<string, mixed>  $fields
     */
    public function byVet(Pet $pet, VetProfile $vet, array $fields): MedicalRecord
    {
        if (isset($fields['amends_id']) && MedicalRecord::query()->where('pet_id', $pet->id)->whereNotNull('sealed_at')->whereKey($fields['amends_id'])->doesntExist()) {
            throw BusinessException::because('health::errors.nothing_to_amend', field: 'amends_id');
        }

        $record = new MedicalRecord(['author_id' => $vet->user_id, 'vet_profile_id' => $vet->id, 'sealed_at' => now()]);

        return $this->write($pet, $fields, $record, fn (): PetDoctor => PetDoctor::query()->firstOrCreate(
            ['pet_id' => $pet->id, 'vet_profile_id' => $vet->id],
            ['name' => $vet->user->name, 'phone' => $vet->phone, 'clinic_name' => $vet->memberships->first()?->organization->name],
        ));
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  callable(): ?PetDoctor  $doctor
     */
    private function write(Pet $pet, array $fields, MedicalRecord $record, callable $doctor): MedicalRecord
    {
        return DB::transaction(function () use ($pet, $fields, $record, $doctor): MedicalRecord {
            $seen = $doctor();
            $isNew = ! $record->exists;
            $record->fill([
                ...Arr::except($fields, [...self::DOCTOR_FIELDS, 'attachments']),
                'pet_id' => $pet->id,
                'doctor_id' => $seen?->id,
            ])->save();
            $this->attach->handle($record, $fields['attachments'] ?? []);

            if ($isNew && $seen !== null) {
                $seen->update([
                    'visits_count' => $seen->visits_count + 1,
                    'last_visit_on' => $seen->last_visit_on?->gt($record->recorded_on) ? $seen->last_visit_on : $record->recorded_on,
                ]);
            }
            $this->updateWeight($pet, $record);
            CareChanged::dispatch($pet->id);

            return $record->refresh();
        });
    }

    /** The pet's card shows the most recent weight. */
    private function updateWeight(Pet $pet, MedicalRecord $record): void
    {
        $newer = MedicalRecord::query()->where('pet_id', $pet->id)->whereNotNull('weight_kg')->where('recorded_on', '>', $record->recorded_on)->exists();

        if ($record->weight_kg !== null && ! $newer) {
            $pet->update(['weight_kg' => $record->weight_kg]);
        }
    }
}
