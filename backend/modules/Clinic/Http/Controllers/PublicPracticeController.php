<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Modules\Clinic\Application\FreeTimes;
use Modules\Clinic\Application\PracticeAccess;
use Modules\Clinic\Domain\Practice;
use Modules\Clinic\Http\Requests\TimesRequest;
use Modules\Clinic\Http\Resources\DoctorChoiceResource;
use Modules\Clinic\Http\Resources\OfferResource;
use Modules\Clinic\Http\Resources\PracticeResource;
use Modules\Shared\Http\ApiResponse;

final class PublicPracticeController
{
    /** What can be booked at a profile page. Nothing at all when the desk takes no bookings. */
    public function show(string $type, string $slug, PracticeAccess $access): JsonResponse
    {
        $practice = Practice::query()->where('is_open', true)->with(Practice::RELATIONS)
            ->whereHas($type === 'vets' ? 'vet' : 'organization', fn ($q) => $q->approved()->where('slug', $slug))->first();

        return ApiResponse::ok($practice === null ? null : [
            ...(new PracticeResource($practice))->resolve(),
            'offers' => OfferResource::collection($practice->offers()->where('is_active', true)->orderBy('id')->limit(60)->get()),
            'doctors' => DoctorChoiceResource::collection($access->doctors($practice)),
        ]);
    }

    public function times(TimesRequest $request, string $id, FreeTimes $times): JsonResponse
    {
        $practice = Practice::query()->with(['organization.mainBranch'])->findOrFail($id);
        $offer = $request->input('offer_id') ? $practice->offers()->findOrFail($request->input('offer_id')) : null;

        return ApiResponse::ok((object) $times->week(
            $practice, CarbonImmutable::parse($request->validated('from')), $request->integer('days', 7), $offer->minutes ?? $practice->slot_minutes, $request->input('vet_profile_id'),
        ));
    }
}
