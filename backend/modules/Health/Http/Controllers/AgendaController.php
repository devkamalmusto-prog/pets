<?php

declare(strict_types=1);

namespace Modules\Health\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Health\Domain\Appointment;
use Modules\Health\Domain\Medicine;
use Modules\Health\Http\Resources\AppointmentResource;
use Modules\Health\Http\Resources\MedicineResource;
use Modules\Pets\Application\PetAccess;
use Modules\Shared\Http\ApiResponse;

/** Today and the coming days, over all the pets of one person. */
final class AgendaController
{
    private const array PET = ['pet.species', 'pet.breed', 'pet.photo'];

    public function __invoke(Request $request, PetAccess $access): JsonResponse
    {
        $pets = $access->query($request->user())->select('id');

        return ApiResponse::ok([
            'appointments' => AppointmentResource::collection(Appointment::query()->open()->whereIn('pet_id', clone $pets)
                ->with([...AppointmentResource::RELATIONS, ...self::PET])->orderBy('starts_at')->limit(30)->get()),
            'medicines' => MedicineResource::collection(Medicine::query()->current()->where('starts_on', '<=', today())->whereIn('pet_id', $pets)
                ->withToday()->with([...MedicineResource::RELATIONS, ...self::PET])->orderByDesc('id')->limit(30)->get()),
        ]);
    }
}
