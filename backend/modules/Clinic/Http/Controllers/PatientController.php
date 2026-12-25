<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Application\PracticeAccess;
use Modules\Clinic\Domain\Booking;
use Modules\Clinic\Domain\BookingStatus;
use Modules\Clinic\Domain\Practice;
use Modules\Clinic\Http\Resources\BillResource;
use Modules\Clinic\Http\Resources\BookingResource;
use Modules\Directory\Domain\WorkAbility;
use Modules\Health\Domain\MedicalRecord;
use Modules\Health\Http\Resources\RecordResource;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Http\Resources\PetSummaryResource;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

/** The animals a desk has seen, each with what this desk itself knows about it. */
final class PatientController
{
    public function __construct(private readonly PracticeAccess $access) {}

    public function index(ListRequest $request, string $practice): JsonResponse
    {
        $desk = $this->access->desk($request->user(), $practice, WorkAbility::Desk);
        $page = $this->patients($desk)->with([...Pet::SUMMARY])
            ->when($request->term(), function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $any) => $any->where('name', 'ilike', $like)
                    ->orWhereHas('owner', fn (Builder $owner) => $owner->where('name', 'ilike', $like)->orWhere('phone', 'like', $like)));
            })->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, PetSummaryResource::class);
    }

    public function show(Request $request, string $practice, string $pet): JsonResponse
    {
        $desk = $this->access->desk($request->user(), $practice, WorkAbility::Desk);
        $patient = $this->patients($desk)->with([...Pet::SUMMARY, 'qr'])->findOrFail($pet);
        $bookings = $desk->bookings()->where('pet_id', $patient->id)->with(BookingResource::RELATIONS)->orderByDesc('starts_at')->limit(50)->get();
        $records = MedicalRecord::query()->where('pet_id', $patient->id)->whereIn('vet_profile_id', $this->access->doctors($desk)->modelKeys())
            ->with(RecordResource::RELATIONS)->orderByDesc('recorded_on')->limit(50)->get();
        $seesMoney = in_array(WorkAbility::Bills, $this->access->abilities($request->user(), $desk), true);

        return ApiResponse::ok([
            'pet' => new PetSummaryResource($patient),
            'code' => $patient->qr->code,
            'client' => $bookings->first(fn (Booking $booking): bool => $booking->client_id !== null)?->client?->only(['id', 'name', 'slug', 'phone']),
            'bookings' => BookingResource::collection($bookings),
            'records' => RecordResource::collection($records),
            'bills' => $seesMoney ? BillResource::collection($desk->bills()->where('pet_id', $patient->id)->orderByDesc('id')->limit(50)->get()) : [],
        ]);
    }

    /** @return Builder<Pet> */
    private function patients(Practice $desk): Builder
    {
        return Pet::query()->where(fn (Builder $q) => $q
            ->whereIn('id', $desk->bookings()->whereNotIn('status', [BookingStatus::Requested, BookingStatus::Declined])->whereNotNull('pet_id')->select('pet_id'))
            ->when($desk->vet_profile_id, fn (Builder $own, string $vet) => $own->orWhereIn('id', MedicalRecord::query()->where('vet_profile_id', $vet)->select('pet_id'))));
    }
}
