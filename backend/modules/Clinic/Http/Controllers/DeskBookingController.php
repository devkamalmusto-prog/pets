<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Application\BookVisit;
use Modules\Clinic\Application\PracticeAccess;
use Modules\Clinic\Domain\Booking;
use Modules\Clinic\Domain\BookingStatus;
use Modules\Clinic\Http\Requests\MoveBookingRequest;
use Modules\Clinic\Http\Requests\StepBookingRequest;
use Modules\Clinic\Http\Requests\WriteBookingRequest;
use Modules\Clinic\Http\Resources\BookingResource;
use Modules\Directory\Domain\WorkAbility;
use Modules\Health\Application\VetVisit;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

/** Bookings as the desk handles them. */
final class DeskBookingController
{
    public function __construct(private readonly PracticeAccess $access, private readonly BookVisit $bookings) {}

    public function index(ListRequest $request, string $practice): JsonResponse
    {
        $desk = $this->access->desk($request->user(), $practice, WorkAbility::Desk);
        $status = $request->input('status');
        $page = $desk->bookings()
            ->when(BookingStatus::tryFrom((string) $status), fn ($q, BookingStatus $one) => $q->where('status', $one))
            ->when($status === 'coming', fn ($q) => $q->open()->where('starts_at', '>=', now()))
            ->when($status === 'past', fn ($q) => $q->where('starts_at', '<', now()))
            ->when($request->term(), function ($q, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($any) => $any->where('guest_name', 'ilike', $like)->orWhere('guest_phone', 'like', $like)->orWhere('guest_pet', 'ilike', $like)
                    ->orWhereHas('pet', fn ($pet) => $pet->where('name', 'ilike', $like))->orWhereHas('client', fn ($client) => $client->where('name', 'ilike', $like)));
            })
            ->with(BookingResource::RELATIONS)->orderBy('starts_at', $status === 'past' ? 'desc' : 'asc')->orderBy('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, BookingResource::class);
    }

    public function show(Request $request, string $practice, string $booking): JsonResponse
    {
        return ApiResponse::ok($this->resource($this->find($request, $practice, $booking)));
    }

    public function store(WriteBookingRequest $request, string $practice): JsonResponse
    {
        $desk = $this->access->desk($request->user(), $practice, WorkAbility::Desk);
        $code = $request->validated('pet_code');
        $pet = $code === null ? null : Pet::query()->whereHas('qr', fn ($q) => $q->where('code', $code))->firstOrFail();

        return ApiResponse::created($this->resource($this->bookings->write($desk, $pet, $request->validated())), __('clinic::messages.booked'));
    }

    public function move(MoveBookingRequest $request, string $practice, string $booking): JsonResponse
    {
        $moved = $this->bookings->move($this->find($request, $practice, $booking), CarbonImmutable::parse($request->validated('starts_at')), $request->validated('vet_profile_id'), byDesk: true);

        return ApiResponse::ok($this->resource($moved), __('clinic::messages.moved'));
    }

    public function step(StepBookingRequest $request, string $practice, string $booking): JsonResponse
    {
        $to = BookingStatus::from($request->validated('status'));

        return ApiResponse::ok($this->resource($this->bookings->step($this->find($request, $practice, $booking), $to, $request->validated('reply'))), __("clinic::messages.{$to->value}"));
    }

    /** The owner agreed while booking, so on the day itself the doctor needs no code. */
    public function openFile(Request $request, string $practice, string $booking, VetVisit $visits): JsonResponse
    {
        $row = $this->find($request, $practice, $booking);
        if (! $row->opensFile() || $row->pet === null) {
            throw BusinessException::because('clinic::errors.file_closed', 403);
        }
        $access = $visits->grant($visits->profile($request->user()), $row->pet);

        return ApiResponse::created(['pet_id' => $access->pet_id, 'expires_at' => $access->expires_at], __('health::messages.visit_open'));
    }

    private function find(Request $request, string $practice, string $booking): Booking
    {
        $desk = $this->access->desk($request->user(), $practice, WorkAbility::Desk);

        return $desk->bookings()->findOrFail($booking)->setRelation('practice', $desk);
    }

    private function resource(Booking $booking): BookingResource
    {
        return new BookingResource($booking->load(BookingResource::RELATIONS));
    }
}
