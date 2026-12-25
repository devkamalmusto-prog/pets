<?php

declare(strict_types=1);

namespace Modules\Health\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Modules\Directory\Domain\VetApproved;
use Modules\Health\Application\HealthCardSection;
use Modules\Health\Application\LinkKnownVet;
use Modules\Health\Application\ProtocolList;
use Modules\Health\Application\RefreshCarePlan;
use Modules\Health\Domain\Appointment;
use Modules\Health\Domain\CareChanged;
use Modules\Health\Domain\MedicalRecord;
use Modules\Health\Domain\Medicine;
use Modules\Health\Domain\MedicineDose;
use Modules\Health\Domain\PetDoctor;
use Modules\Health\Domain\Protocol;
use Modules\Health\Domain\Reminder;
use Modules\Health\Domain\VetAccess;
use Modules\Health\Infrastructure\Console\SendReminders;
use Modules\Pets\Application\Contracts\CardSection;
use Modules\Pets\Application\PetCard;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetChanged;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class HealthServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag(HealthCardSection::class, CardSection::TAG);
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'appointment' => Appointment::class,
            'medicine' => Medicine::class,
            'medicine_dose' => MedicineDose::class,
            'medical_record' => MedicalRecord::class,
            'pet_doctor' => PetDoctor::class,
            'protocol' => Protocol::class,
            'reminder' => Reminder::class,
            'vet_access' => VetAccess::class,
        ]);

        // A pet's medical history outlives everything else about it.
        Pet::resolveRelationUsing('medicalRecords', fn (Pet $pet) => $pet->hasMany(MedicalRecord::class));
        Pet::protectBy('medicalRecords');

        Event::listen(PetChanged::class, static fn (PetChanged $event) => RefreshCarePlan::dispatch($event->petId));
        Event::listen(CareChanged::class, static function (CareChanged $event): void {
            PetCard::forget($event->petId);
            RefreshCarePlan::dispatch($event->petId);
        });
        Event::listen(VetApproved::class, LinkKnownVet::class);

        $this->app->make(ReferenceRegistry::class)->add(new ProtocolList);
        $this->app->make(SettingRegistry::class)->add(new SettingGroup('visits', 'stethoscope', fn (): array => [
            Field::number('pin_minutes', 2, 240)->required()->default(15),
            Field::number('pin_tries', 3, 20)->required()->default(5),
            Field::number('access_hours', 1, 168)->required()->default(4),
            Field::number('remind_days', 1, 60)->required()->default(7),
        ]));
        $this->commands([SendReminders::class]);
    }
}
