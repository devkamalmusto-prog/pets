<?php

declare(strict_types=1);

namespace Modules\Health\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Health\Application\CareDesk;
use Modules\Health\Domain\Appointment;
use Modules\Health\Domain\AppointmentStatus;
use Modules\Health\Domain\BookedVisitCancelled;
use Modules\Health\Http\Requests\CloseAppointmentRequest;
use Modules\Health\Http\Requests\SaveAppointmentRequest;
use Modules\Health\Http\Resources\AppointmentResource;
use Modules\Identity\Application\Notify;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class AppointmentController
{
    public function __construct(private readonly CareDesk $desk, private readonly Notify $notify) {}

    public function index(ListRequest $request, string $id): JsonResponse
    {
        $past = $request->input('status') === 'past';
        $page = Appointment::query()->where('pet_id', $this->desk->pet($request, $id)->id)
            ->when($past, fn ($q) => $q->whereNot('status', AppointmentStatus::Scheduled), fn ($q) => $q->open())
            ->with(AppointmentResource::RELATIONS)
            ->orderBy('starts_at', $past ? 'desc' : 'asc')->orderBy('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, AppointmentResource::class);
    }

    public function show(Request $request, string $id, string $appointment): JsonResponse
    {
        return ApiResponse::ok($this->resource($this->find($request, $id, $appointment)));
    }

    public function store(SaveAppointmentRequest $request, string $id): JsonResponse
    {
        $pet = $this->desk->writablePet($request, $id);
        $vet = $this->desk->vet($request);
        $appointment = Appointment::query()->create([...$request->fields(), 'pet_id' => $pet->id, 'vet_profile_id' => $vet?->id])->refresh();
        if ($vet !== null) {
            $this->notify->handle($pet->owner, 'health::notifications.booked', [
                'pet' => $pet->name, 'vet' => $vet->user->name, 'title' => $appointment->title, 'date' => $appointment->starts_at->toDateString(),
            ], "/app/pets/{$pet->id}", 'calendar-plus');
        }

        return ApiResponse::created($this->resource($appointment), __('health::messages.booked'));
    }

    public function update(SaveAppointmentRequest $request, string $id, string $appointment): JsonResponse
    {
        $booked = $this->open($request, $id, $appointment);
        $this->desk->ensureAuthor($request, $booked);
        if ($booked->booking_id !== null) {
            throw BusinessException::because('health::errors.booked_at_clinic', 409);
        }
        $booked->fill($request->fields());
        if ($booked->isDirty('starts_at')) {
            $booked->reminded_at = null;
        }
        $booked->save();

        return ApiResponse::ok($this->resource($booked), __('shared::messages.updated'));
    }

    /** Both sides may close a visit, whoever booked it: it happened, or it will not. */
    public function close(CloseAppointmentRequest $request, string $id, string $appointment): JsonResponse
    {
        $booked = $this->open($request, $id, $appointment);
        $booked->update(['status' => $request->validated('status')]);
        if ($booked->status === AppointmentStatus::Cancelled) {
            $booked->booking_id === null ? $this->tellOtherSide($request, $booked) : BookedVisitCancelled::dispatch($booked->booking_id);
        }

        return ApiResponse::ok($this->resource($booked), __('health::messages.'.$booked->status->value));
    }

    private function tellOtherSide(Request $request, Appointment $booked): void
    {
        $byVet = $this->desk->vet($request) !== null;
        $other = $byVet ? $booked->pet->owner : $booked->vet?->user;
        if ($other !== null) {
            $this->notify->handle($other, 'health::notifications.booking_cancelled', [
                'pet' => $booked->pet->name, 'title' => $booked->title, 'date' => $booked->starts_at->toDateString(),
            ], $byVet ? "/app/pets/{$booked->pet_id}" : '/vet', 'circle-x');
        }
    }

    private function find(Request $request, string $petId, string $id): Appointment
    {
        return Appointment::query()->where('pet_id', $this->desk->pet($request, $petId)->id)->findOrFail($id);
    }

    private function open(Request $request, string $petId, string $id): Appointment
    {
        $appointment = $this->find($request, $petId, $id);
        if ($appointment->status !== AppointmentStatus::Scheduled) {
            throw BusinessException::because('health::errors.appointment_closed', 409);
        }

        return $appointment;
    }

    private function resource(Appointment $appointment): AppointmentResource
    {
        return new AppointmentResource($appointment->load(AppointmentResource::RELATIONS));
    }
}
