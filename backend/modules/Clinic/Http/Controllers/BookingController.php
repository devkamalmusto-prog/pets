<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Application\BookVisit;
use Modules\Clinic\Domain\Booking;
use Modules\Clinic\Domain\BookingStatus;
use Modules\Clinic\Domain\Practice;
use Modules\Clinic\Http\Requests\AskBookingRequest;
use Modules\Clinic\Http\Requests\MoveBookingRequest;
use Modules\Clinic\Http\Resources\BookingResource;
use Modules\Pets\Application\PetAccess;
use Modules\Ratings\Application\RateSubject;
use Modules\Ratings\Domain\Rating;
use Modules\Ratings\Http\Requests\RateRequest;
use Modules\Ratings\Http\Resources\RatingResource;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

/** A person's own bookings at clinics. */
final class BookingController
{
    private const array RELATIONS = [...BookingResource::RELATIONS, 'practice.vet.user.avatar', 'practice.vet.governorate', 'practice.vet.city',
        'practice.organization.logo', 'practice.organization.mainBranch.governorate', 'practice.organization.mainBranch.city'];

    public function __construct(private readonly BookVisit $bookings) {}

    public function index(ListRequest $request): JsonResponse
    {
        $past = $request->input('status') === 'past';
        $page = Booking::query()->where('client_id', $request->user()->id)
            ->when($past, fn ($q) => $q->whereNotIn('status', BookingStatus::OPEN), fn ($q) => $q->open())
            ->with(self::RELATIONS)->orderBy('starts_at', $past ? 'desc' : 'asc')->orderBy('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, BookingResource::class);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $booking = $this->mine($request, $id);
        $rating = Rating::query()->where('about_type', 'booking')->where('about_id', $id)->with(RatingResource::RELATIONS)->first();

        return ApiResponse::ok([...(new BookingResource($booking))->resolve(), 'my_rating' => $rating ? new RatingResource($rating) : null]);
    }

    public function store(AskBookingRequest $request, PetAccess $pets): JsonResponse
    {
        $practice = Practice::query()->with(Practice::RELATIONS)->findOrFail($request->string('practice_id')->toString());
        $pet = $pets->managed($request->user(), $request->string('pet_id')->toString());
        $booking = $this->bookings->ask($request->user(), $pet, $practice, $request->safe()->except(['practice_id', 'pet_id']));

        return ApiResponse::created(new BookingResource($booking->load(self::RELATIONS)), __($practice->confirms_itself ? 'clinic::messages.booked' : 'clinic::messages.asked'));
    }

    public function move(MoveBookingRequest $request, string $id): JsonResponse
    {
        $booking = $this->bookings->move($this->mine($request, $id), CarbonImmutable::parse($request->validated('starts_at')), $request->validated('vet_profile_id'), byDesk: false);

        return ApiResponse::ok(new BookingResource($booking->load(self::RELATIONS)), __('clinic::messages.moved'));
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok(new BookingResource($this->bookings->cancelByClient($this->mine($request, $id))), __('clinic::messages.cancelled'));
    }

    public function rate(RateRequest $request, string $id, RateSubject $rate): JsonResponse
    {
        $booking = $this->mine($request, $id);
        $subject = $booking->practice->organization ?? $booking->practice->vet;
        if ($booking->status !== BookingStatus::Done || $subject === null) {
            throw BusinessException::because('clinic::errors.not_done', 409);
        }
        $rating = $rate->handle($request->user(), $subject, $booking, $request->integer('stars'), $request->validated('words'));

        return ApiResponse::ok(new RatingResource($rating->load(RatingResource::RELATIONS)), __('ratings::messages.rated'));
    }

    private function mine(Request $request, string $id): Booking
    {
        return Booking::query()->where('client_id', $request->user()->id)->with(self::RELATIONS)->findOrFail($id);
    }
}
