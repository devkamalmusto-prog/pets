<?php

declare(strict_types=1);

namespace Modules\Hosting\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Hosting\Application\ArrangeStay;
use Modules\Hosting\Domain\HostProfile;
use Modules\Hosting\Domain\HostStay;
use Modules\Hosting\Domain\StayStatus;
use Modules\Hosting\Http\Requests\AnswerStayRequest;
use Modules\Hosting\Http\Requests\AskStayRequest;
use Modules\Hosting\Http\Requests\HostFilterRequest;
use Modules\Hosting\Http\Requests\OfferStayRequest;
use Modules\Hosting\Http\Resources\StayResource;
use Modules\Identity\Application\Blocks;
use Modules\Pets\Application\PetAccess;
use Modules\Ratings\Application\RateSubject;
use Modules\Ratings\Domain\Rating;
use Modules\Ratings\Http\Requests\RateRequest;
use Modules\Ratings\Http\Resources\RatingResource;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class StayController
{
    public function __construct(private readonly ArrangeStay $stays) {}

    /** Pets that look for a home for some days, for whoever can help. */
    public function calls(HostFilterRequest $request): JsonResponse
    {
        $reader = $request->user('sanctum');
        $page = HostStay::query()->where('status', StayStatus::Open)->where('ends_on', '>=', today())->whereHas('pet')
            ->when($request->input('species_id'), fn (Builder $q, string $id) => $q->whereRelation('pet', 'species_id', $id))
            ->when($request->input('governorate_id'), fn (Builder $q, string $id) => $q->where('governorate_id', $id))
            ->when($request->input('city_id'), fn (Builder $q, string $id) => $q->where('city_id', $id))
            ->when($reader, function (Builder $q) use ($reader): void {
                Blocks::hide($q->getQuery(), (string) $reader?->getAuthIdentifier(), 'host_stays.owner_id');
            })
            ->with(StayResource::RELATIONS)->withCount(['offers' => fn (Builder $q) => $q->where('status', StayStatus::Offered)])
            ->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, StayResource::class);
    }

    /** Both sides of a person: the pets they sent, and the pets they took. */
    public function index(ListRequest $request): JsonResponse
    {
        $me = $request->user()->id;
        $side = $request->input('status');
        $page = HostStay::query()
            ->where(fn (Builder $q) => match ($side) {
                'hosting' => $q->where('host_id', $me),
                // Offers that wait are read on the call they answer, not as rows of their own.
                'sent' => $q->where('owner_id', $me)->where(fn (Builder $own) => $own->whereNull('call_id')->orWhereNotIn('status', [StayStatus::Offered, StayStatus::Declined])),
                default => $q->where('owner_id', $me)->orWhere('host_id', $me),
            })
            ->with(StayResource::RELATIONS)->withCount(['offers' => fn (Builder $q) => $q->where('status', StayStatus::Offered)])
            ->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, StayResource::class);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $stay = $this->find($request, $id);
        $offers = $stay->status === StayStatus::Open && $stay->owner_id === $request->user()->id
            ? $stay->offers()->where('status', StayStatus::Offered)->with(StayResource::RELATIONS)->orderBy('id')->limit(50)->get() : [];
        $rating = Rating::query()->where('about_type', 'host_stay')->where('about_id', $id)->with(RatingResource::RELATIONS)->first();

        return ApiResponse::ok([...(new StayResource($stay))->resolve(), 'answers' => StayResource::collection($offers), 'rating' => $rating ? new RatingResource($rating) : null]);
    }

    public function store(AskStayRequest $request, PetAccess $pets): JsonResponse
    {
        $pet = $pets->managed($request->user(), $request->string('pet_id')->toString());
        $host = $request->filled('host_id') ? HostProfile::query()->with('user')->findOrFail($request->string('host_id')->toString()) : null;
        $stay = $this->stays->ask($request->user(), $pet, $host, $request->safe()->except(['pet_id', 'host_id']));

        return ApiResponse::created($this->resource($stay), __($host ? 'hosting::messages.asked' : 'hosting::messages.called'));
    }

    public function offer(OfferStayRequest $request, string $id): JsonResponse
    {
        $call = HostStay::query()->with(['owner', 'pet'])->findOrFail($id);
        if (Blocks::between($request->user()->id, $call->owner_id)) {
            abort(404);
        }

        return ApiResponse::created($this->resource($this->stays->offer($request->user(), $call, $request->validated('message'), $request->integer('price_per_day') ?: null)), __('hosting::messages.offered'));
    }

    public function answer(AnswerStayRequest $request, string $id): JsonResponse
    {
        $stay = $this->find($request, $id);
        $answers = $stay->status === StayStatus::Offered ? $stay->owner_id : $stay->host_id;
        abort_unless($answers === $request->user()->id, 404);

        return ApiResponse::ok($this->resource($this->stays->answer($stay, $request->boolean('approve'))), __($request->boolean('approve') ? 'hosting::messages.accepted' : 'hosting::messages.declined'));
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok($this->resource($this->stays->cancel($request->user(), $this->find($request, $id))), __('hosting::messages.cancelled'));
    }

    public function giveBack(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok($this->resource($this->stays->giveBack($this->owned($request, $id))), __('hosting::messages.returned'));
    }

    public function rate(RateRequest $request, string $id, RateSubject $rate): JsonResponse
    {
        $stay = $this->owned($request, $id);
        $host = HostProfile::query()->firstOrCreate(['user_id' => $stay->host_id], ['is_open' => false]);
        if ($stay->status !== StayStatus::Returned) {
            throw BusinessException::because('hosting::errors.not_returned', 409);
        }
        $rating = DB::transaction(fn (): Rating => $rate->handle($request->user(), $host, $stay, $request->integer('stars'), $request->validated('words')));

        return ApiResponse::ok(new RatingResource($rating->load(RatingResource::RELATIONS)), __('ratings::messages.rated'));
    }

    private function find(Request $request, string $id): HostStay
    {
        $me = $request->user()->id;

        return HostStay::query()->where(fn (Builder $q) => $q->where('owner_id', $me)->orWhere('host_id', $me)->orWhere('status', StayStatus::Open))
            ->with(StayResource::RELATIONS)->findOrFail($id);
    }

    private function owned(Request $request, string $id): HostStay
    {
        return HostStay::query()->where('owner_id', $request->user()->id)->with(StayResource::RELATIONS)->findOrFail($id);
    }

    private function resource(HostStay $stay): StayResource
    {
        return new StayResource($stay->load(StayResource::RELATIONS));
    }
}
