<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Clinic\Application\MonthReport;
use Modules\Clinic\Application\PracticeAccess;
use Modules\Clinic\Domain\Booking;
use Modules\Clinic\Domain\BookingStatus;
use Modules\Clinic\Domain\Practice;
use Modules\Clinic\Http\Requests\DayRequest;
use Modules\Clinic\Http\Requests\SavePracticeRequest;
use Modules\Clinic\Http\Resources\BookingResource;
use Modules\Clinic\Http\Resources\DoctorChoiceResource;
use Modules\Clinic\Http\Resources\PracticeResource;
use Modules\Directory\Domain\WorkAbility;
use Modules\Shared\Http\ApiResponse;

/** The desk itself: the day at a glance, how it works and its numbers. */
final class DeskController
{
    public function __construct(private readonly PracticeAccess $access) {}

    /** Every desk the person works at, with how many people wait for an answer. */
    public function index(Request $request): JsonResponse
    {
        $desks = $this->access->mine($request->user());
        $waiting = Booking::query()->whereIn('practice_id', $desks->modelKeys())->where('status', BookingStatus::Requested)
            ->toBase()->selectRaw('practice_id, count(*) AS n')->groupBy('practice_id')->pluck('n', 'practice_id');

        return ApiResponse::ok($desks->map(fn (Practice $practice): array => [
            ...(new PracticeResource($practice))->resolve(),
            'abilities' => $this->access->abilities($request->user(), $practice),
            'waiting' => (int) ($waiting[$practice->id] ?? 0),
        ]));
    }

    public function show(Request $request, string $practice): JsonResponse
    {
        return ApiResponse::ok($this->desk($request, $this->access->desk($request->user(), $practice, WorkAbility::Desk)));
    }

    public function update(SavePracticeRequest $request, string $practice): JsonResponse
    {
        $desk = $this->access->desk($request->user(), $practice, WorkAbility::Settings);
        DB::transaction(function () use ($desk, $request): void {
            $desk->update($request->validated());
            ($desk->organization ?? $desk->vet)?->update(['takes_bookings' => $desk->is_open]);
        });

        return ApiResponse::ok($this->desk($request, $desk), __('shared::messages.updated'));
    }

    public function day(DayRequest $request, string $practice): JsonResponse
    {
        $desk = $this->access->desk($request->user(), $practice, WorkAbility::Desk);
        $day = $request->day();
        $bookings = $desk->bookings()->whereBetween('starts_at', [$day->startOfDay(), $day->endOfDay()])
            ->with(BookingResource::RELATIONS)->orderBy('starts_at')->orderBy('id')->limit(200)->get();
        $open = $desk->openOn($day);

        return ApiResponse::ok([
            'date' => $day->toDateString(),
            'opens' => $open ? $open[0]->format('H:i') : null,
            'closes' => $open ? $open[1]->format('H:i') : null,
            'waiting' => $desk->bookings()->where('status', BookingStatus::Requested)->count(),
            'bookings' => BookingResource::collection($bookings),
        ]);
    }

    public function report(DayRequest $request, string $practice, MonthReport $report): JsonResponse
    {
        return ApiResponse::ok($report->of($this->access->desk($request->user(), $practice, WorkAbility::Bills), $request->month()));
    }

    /** @return array<string, mixed> */
    private function desk(Request $request, Practice $practice): array
    {
        return [
            ...(new PracticeResource($practice))->resolve(),
            ...PracticeResource::settings($practice),
            'abilities' => $this->access->abilities($request->user(), $practice),
            'doctors' => DoctorChoiceResource::collection($this->access->doctors($practice)),
        ];
    }
}
