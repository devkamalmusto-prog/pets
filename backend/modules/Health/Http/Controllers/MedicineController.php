<?php

declare(strict_types=1);

namespace Modules\Health\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Health\Application\CareDesk;
use Modules\Health\Domain\CareChanged;
use Modules\Health\Domain\Medicine;
use Modules\Health\Domain\MedicineDose;
use Modules\Health\Http\Requests\SaveMedicineRequest;
use Modules\Health\Http\Resources\MedicineResource;
use Modules\Identity\Application\Notify;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class MedicineController
{
    public function __construct(private readonly CareDesk $desk) {}

    public function index(ListRequest $request, string $id): JsonResponse
    {
        $page = $this->medicines($request, $id)
            ->when($request->input('status') === 'past', fn (Builder $q) => $q->where(fn (Builder $over) => $over->whereNotNull('stopped_at')->orWhere('ends_on', '<', today())), fn (Builder $q) => $q->current())
            ->orderByDesc('starts_on')->orderByDesc('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, MedicineResource::class);
    }

    public function show(Request $request, string $id, string $medicine): JsonResponse
    {
        return $this->answer($request, $id, $medicine);
    }

    public function store(SaveMedicineRequest $request, string $id, Notify $notify): JsonResponse
    {
        $pet = $this->desk->writablePet($request, $id);
        $vet = $this->desk->vet($request);
        $medicine = Medicine::query()->create([...$request->validated(), 'pet_id' => $pet->id, 'vet_profile_id' => $vet?->id]);
        CareChanged::dispatch($pet->id);
        if ($vet !== null) {
            $notify->handle($pet->owner, 'health::notifications.prescribed', ['pet' => $pet->name, 'vet' => $vet->user->name, 'title' => $medicine->name], "/app/pets/{$pet->id}", 'pill');
        }

        return $this->answer($request, $id, $medicine->id, __('shared::messages.created'), 201);
    }

    public function update(SaveMedicineRequest $request, string $id, string $medicine): JsonResponse
    {
        $taken = $this->current($request, $id, $medicine);
        $this->desk->ensureAuthor($request, $taken);
        $taken->update($request->validated());
        CareChanged::dispatch($taken->pet_id);

        return $this->answer($request, $id, $medicine, __('shared::messages.updated'));
    }

    /** Stopping early is up to whoever is with the pet. The medicine stays in its history. */
    public function stop(Request $request, string $id, string $medicine): JsonResponse
    {
        $taken = $this->current($request, $id, $medicine);
        $taken->update(['stopped_at' => now()]);
        CareChanged::dispatch($taken->pet_id);

        return $this->answer($request, $id, $medicine, __('health::messages.stopped'));
    }

    public function give(Request $request, string $id, string $medicine): JsonResponse
    {
        $taken = $this->current($request, $id, $medicine);
        DB::transaction(function () use ($taken, $request): void {
            $locked = Medicine::query()->lockForUpdate()->findOrFail($taken->id);
            if ($locked->starts_on->isFuture() || $locked->doses()->where('given_on', today())->count() >= $locked->times_per_day) {
                throw BusinessException::because('health::errors.no_dose_left', 409);
            }
            MedicineDose::query()->create(['medicine_id' => $locked->id, 'given_on' => today(), 'given_by' => $request->user()->id]);
        });

        return $this->answer($request, $id, $medicine, __('health::messages.dose_given'));
    }

    /** A dose ticked by mistake. */
    public function takeBack(Request $request, string $id, string $medicine): JsonResponse
    {
        $this->current($request, $id, $medicine)->doses()->where('given_on', today())->orderByDesc('id')->first()?->forceDelete();

        return $this->answer($request, $id, $medicine, __('health::messages.dose_removed'));
    }

    /** @return Builder<Medicine> */
    private function medicines(Request $request, string $petId): Builder
    {
        return Medicine::query()->where('pet_id', $this->desk->pet($request, $petId)->id)->withToday()->with(MedicineResource::RELATIONS);
    }

    private function current(Request $request, string $petId, string $id): Medicine
    {
        $medicine = $this->medicines($request, $petId)->findOrFail($id);
        if (! $medicine->isCurrent()) {
            throw BusinessException::because('health::errors.medicine_over', 409);
        }

        return $medicine;
    }

    private function answer(Request $request, string $petId, string $id, ?string $message = null, int $status = 200): JsonResponse
    {
        $resource = new MedicineResource($this->medicines($request, $petId)->findOrFail($id));

        return $status === 201 ? ApiResponse::created($resource, $message) : ApiResponse::ok($resource, $message);
    }
}
