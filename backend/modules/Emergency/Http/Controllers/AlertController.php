<?php

declare(strict_types=1);

namespace Modules\Emergency\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Emergency\Application\ReportLost;
use Modules\Emergency\Domain\AlertStatus;
use Modules\Emergency\Domain\LostAlert;
use Modules\Emergency\Http\Requests\LostAlertRequest;
use Modules\Emergency\Http\Requests\ResolveRequest;
use Modules\Emergency\Http\Resources\AlertResource;
use Modules\Emergency\Http\Resources\SightingResource;
use Modules\Pets\Application\PetAccess;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class AlertController
{
    public function __construct(private readonly PetAccess $access, private readonly ReportLost $report) {}

    /** The pet's open report with its sightings, or nothing. */
    public function show(Request $request, string $id): JsonResponse
    {
        $alert = LostAlert::query()->active()->where('pet_id', $this->access->managed($request->user(), $id)->id)
            ->with([...AlertResource::RELATIONS, 'sightings.attachments'])->first();

        return ApiResponse::ok($alert ? [
            ...(new AlertResource($alert))->resolve($request),
            'sightings' => SightingResource::collection($alert->sightings),
        ] : null);
    }

    public function store(LostAlertRequest $request, string $id): JsonResponse
    {
        $alert = $this->report->open($this->access->managed($request->user(), $id), $request->user(), $request->fields());

        return ApiResponse::created(new AlertResource($alert->load(AlertResource::RELATIONS)), __('emergency::messages.opened'));
    }

    public function resolve(ResolveRequest $request, string $id): JsonResponse
    {
        $alert = LostAlert::query()->active()->whereIn('pet_id', $this->access->query($request->user())->select('id'))->with('pet')->findOrFail($id);
        $outcome = AlertStatus::from($request->validated('outcome'));
        $this->report->close($alert, $outcome);

        return ApiResponse::ok(message: __("emergency::messages.{$outcome->value}", ['name' => $alert->pet->name]));
    }

    public function monitor(ListRequest $request): JsonResponse
    {
        $page = LostAlert::query()->whereHas('pet')->with(AlertResource::RELATIONS)->withCount('sightings')
            ->when(AlertStatus::tryFrom((string) $request->input('status')), fn (Builder $q, AlertStatus $status) => $q->where('status', $status))
            ->when($request->term(), fn (Builder $q, string $term) => $q->whereRelation('pet', 'name', 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, AlertResource::class);
    }
}
