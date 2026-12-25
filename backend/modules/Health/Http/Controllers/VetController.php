<?php

declare(strict_types=1);

namespace Modules\Health\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Health\Application\SaveRecord;
use Modules\Health\Application\VetVisit;
use Modules\Health\Domain\Appointment;
use Modules\Health\Domain\MedicalRecord;
use Modules\Health\Domain\VetAccess;
use Modules\Health\Http\Requests\OpenVisitRequest;
use Modules\Health\Http\Requests\RecordFilterRequest;
use Modules\Health\Http\Requests\SaveRecordRequest;
use Modules\Health\Http\Requests\VerifyAgeRequest;
use Modules\Health\Http\Resources\AppointmentResource;
use Modules\Health\Http\Resources\RecordResource;
use Modules\Identity\Application\Notify;
use Modules\Pets\Application\PetCard;
use Modules\Pets\Domain\CardAudience;
use Modules\Pets\Http\Resources\PetSummaryResource;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;

final class VetController
{
    public function __construct(private readonly VetVisit $visits) {}

    public function dashboard(Request $request): JsonResponse
    {
        $vet = $this->visits->profile($request->user());
        $mine = MedicalRecord::query()->where('vet_profile_id', $vet->id);
        $open = VetAccess::query()->where('vet_user_id', $vet->user_id)->where('expires_at', '>', now())->whereHas('pet')
            ->with(['pet.species', 'pet.breed', 'pet.photo'])->orderByDesc('id')->limit(30)->get()->unique('pet_id')->values();
        $upcoming = (clone $mine)->whereBetween('next_due_on', [today(), today()->addDays(30)])->whereHas('pet')
            ->with(['pet.species', 'pet.breed', 'pet.photo'])->orderBy('next_due_on')->limit(30)->get();

        $booked = Appointment::query()->open()->where('vet_profile_id', $vet->id)->whereHas('pet')
            ->with([...AppointmentResource::RELATIONS, 'pet.species', 'pet.breed', 'pet.photo'])->orderBy('starts_at')->limit(30)->get();

        return ApiResponse::ok([
            'appointments' => AppointmentResource::collection($booked),
            'sealed_total' => (clone $mine)->count(),
            'sealed_this_month' => (clone $mine)->where('recorded_on', '>=', today()->startOfMonth())->count(),
            'patients_total' => (clone $mine)->distinct()->count('pet_id'),
            'open' => $open->map(fn (VetAccess $access): array => ['pet' => new PetSummaryResource($access->pet), 'expires_at' => $access->expires_at]),
            'upcoming' => $upcoming->map(fn (MedicalRecord $record): array => [
                'pet' => new PetSummaryResource($record->pet), 'title' => $record->title, 'due_on' => $record->next_due_on?->toDateString(),
            ]),
        ]);
    }

    public function open(OpenVisitRequest $request): JsonResponse
    {
        $access = $this->visits->open($this->visits->profile($request->user()), $request->validated('code'), $request->validated('pin'));

        return ApiResponse::created(['pet_id' => $access->pet_id, 'expires_at' => $access->expires_at], __('health::messages.visit_open'));
    }

    public function pet(Request $request, string $id, PetCard $card): JsonResponse
    {
        $pet = $this->visits->pet($request->user(), $id);

        return ApiResponse::ok([
            ...$card->build($pet, CardAudience::Vet),
            'microchip_number' => $pet->microchip_number,
            'weight_kg' => $pet->weight_kg === null ? null : (float) $pet->weight_kg,
            'blood_type' => $pet->blood_type,
        ]);
    }

    public function records(RecordFilterRequest $request, string $id): JsonResponse
    {
        $page = MedicalRecord::query()->where('pet_id', $this->visits->pet($request->user(), $id)->id)
            ->when($request->input('kind'), fn ($q, string $kind) => $q->where('kind', $kind))
            ->with(RecordResource::RELATIONS)->orderByDesc('recorded_on')->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, RecordResource::class);
    }

    public function record(Request $request, string $id, string $record): JsonResponse
    {
        $pet = $this->visits->pet($request->user(), $id);

        return ApiResponse::ok(new RecordResource(MedicalRecord::query()->where('pet_id', $pet->id)->with(RecordResource::RELATIONS)->findOrFail($record)));
    }

    public function store(SaveRecordRequest $request, string $id, SaveRecord $save, Notify $notify): JsonResponse
    {
        $vet = $this->visits->profile($request->user());
        $pet = $this->visits->pet($request->user(), $id, ['owner']);
        $record = $save->byVet($pet, $vet, $request->validated());
        $notify->handle($pet->owner, 'health::notifications.sealed', ['pet' => $pet->name, 'vet' => $vet->user->name, 'title' => $record->title], "/app/pets/{$pet->id}/records/{$record->id}", 'badge-check');

        return ApiResponse::created(new RecordResource($record->load(RecordResource::RELATIONS)), __('health::messages.sealed'));
    }

    public function verifyAge(VerifyAgeRequest $request, string $id): JsonResponse
    {
        $this->visits->profile($request->user());
        $pet = $this->visits->pet($request->user(), $id);

        if ($pet->is_age_verified) {
            throw BusinessException::because('health::errors.age_locked', 409);
        }
        $pet->update([...$request->validated(), 'is_age_verified' => true]);

        return ApiResponse::ok(message: __('health::messages.age_locked'));
    }
}
