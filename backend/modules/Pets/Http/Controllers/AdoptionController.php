<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Pets\Application\TransferPet;
use Modules\Pets\Domain\AdoptionRequest;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetStatus;
use Modules\Pets\Domain\RequestStatus;
use Modules\Pets\Http\Requests\AdoptRequest;
use Modules\Pets\Http\Resources\AdoptionRequestResource;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class AdoptionController
{
    /** Requests this person sent, and those sent for pets they manage. */
    public function index(ListRequest $request): JsonResponse
    {
        $page = $this->visibleTo($request->user())->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, AdoptionRequestResource::class);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok(new AdoptionRequestResource($this->visibleTo($request->user())->findOrFail($id)));
    }

    public function store(AdoptRequest $request, string $slug, Notify $notify): JsonResponse
    {
        $user = $request->user();
        $pet = Pet::query()->where('slug', $slug)->where('status', PetStatus::ForAdoption)->with('owner')->firstOrFail();

        if ($pet->owner_id === $user->id) {
            throw BusinessException::because('pets::errors.own_pet', 409);
        }
        if (AdoptionRequest::query()->where(['pet_id' => $pet->id, 'user_id' => $user->id, 'status' => RequestStatus::Pending])->exists()) {
            throw BusinessException::because('pets::errors.already_asked', 409);
        }

        $adoption = AdoptionRequest::query()->create(['pet_id' => $pet->id, 'user_id' => $user->id, 'message' => $request->validated('message')]);
        $notify->handle($pet->owner, 'pets::notifications.adoption_asked', ['pet' => $pet->name, 'person' => $user->name], "/app/requests/{$adoption->id}", 'heart-handshake');

        return ApiResponse::created(null, __('pets::messages.adoption_sent'));
    }

    /** Saying yes offers the pet to the person. The hand-over is theirs to confirm. */
    public function accept(Request $request, string $id, TransferPet $transfers, Notify $notify): JsonResponse
    {
        $adoption = $this->pending($request->user(), $id);
        $transfers->offer($adoption->pet, $request->user(), $adoption->user, null);
        $adoption->update(['status' => RequestStatus::Accepted]);
        $notify->handle($adoption->user, 'pets::notifications.adoption_accepted', ['pet' => $adoption->pet->name], '/app/requests', 'badge-check');

        return ApiResponse::ok(message: __('pets::messages.adoption_accepted'));
    }

    public function decline(Request $request, string $id, Notify $notify): JsonResponse
    {
        $adoption = $this->pending($request->user(), $id);
        $adoption->update(['status' => RequestStatus::Declined]);
        $notify->handle($adoption->user, 'pets::notifications.adoption_declined', ['pet' => $adoption->pet->name], '/app/requests', 'circle-x');

        return ApiResponse::ok(message: __('pets::messages.request_closed'));
    }

    /** @return Builder<AdoptionRequest> */
    private function visibleTo(User $user): Builder
    {
        return AdoptionRequest::query()
            ->where(fn (Builder $q) => $q->where('user_id', $user->id)->orWhereHas('pet', fn (Builder $pet) => $pet->managedBy($user)))
            ->whereHas('pet')
            ->with(AdoptionRequestResource::RELATIONS);
    }

    private function pending(User $user, string $id): AdoptionRequest
    {
        return AdoptionRequest::query()
            ->where('status', RequestStatus::Pending)
            ->whereHas('pet', fn (Builder $pet) => $pet->managedBy($user))
            ->with(['pet', 'user'])
            ->findOrFail($id);
    }
}
