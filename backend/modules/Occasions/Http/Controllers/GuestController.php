<?php

declare(strict_types=1);

namespace Modules\Occasions\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Occasions\Application\GuestList;
use Modules\Occasions\Domain\Guest;
use Modules\Occasions\Domain\Occasion;
use Modules\Occasions\Http\Requests\AnswerGuestRequest;
use Modules\Occasions\Http\Requests\InviteRequest;
use Modules\Occasions\Http\Requests\JoinRequest;
use Modules\Pets\Application\PetAccess;
use Modules\Shared\Http\ApiResponse;

final class GuestController
{
    public function __construct(private readonly GuestList $guests) {}

    public function invite(InviteRequest $request, string $id): JsonResponse
    {
        $occasion = Occasion::query()->whereHas('host', fn (Builder $pet) => $pet->managedBy($request->user()))->with('host')->findOrFail($id);
        $this->guests->invite($request->user(), $occasion, $request->validated('guest_code'), $request->boolean('accept_kinship'));

        return ApiResponse::created(null, __('occasions::messages.invited'));
    }

    public function join(JoinRequest $request, string $id, PetAccess $access): JsonResponse
    {
        $pet = $access->managed($request->user(), $request->validated('pet_id'));
        $this->guests->join($request->user(), Occasion::query()->with('host.owner')->findOrFail($id), $pet);

        return ApiResponse::created(null, __('occasions::messages.asked'));
    }

    /** An invitation is answered by the guest, a request to join by the host. */
    public function answer(AnswerGuestRequest $request, string $id): JsonResponse
    {
        $user = $request->user();
        $guest = Guest::query()->with(['occasion.host.owner', 'pet.owner'])
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $invited) => $invited->where('asked_to_join', false)->whereHas('pet', fn (Builder $pet) => $pet->managedBy($user)))
                ->orWhere(fn (Builder $asked) => $asked->where('asked_to_join', true)->whereHas('occasion.host', fn (Builder $pet) => $pet->managedBy($user))))
            ->findOrFail($id);
        $this->guests->answer($guest, $request->boolean('approve'));

        return ApiResponse::ok(message: __('pets::messages.request_closed'));
    }

    public function leave(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $guest = Guest::query()->with('occasion')->whereIn('status', ['pending', 'accepted'])
            ->where(fn (Builder $q) => $q->whereHas('pet', fn (Builder $pet) => $pet->managedBy($user))->orWhereHas('occasion.host', fn (Builder $pet) => $pet->managedBy($user)))
            ->findOrFail($id);
        $this->guests->leave($guest);

        return ApiResponse::ok(message: __('occasions::messages.left'));
    }
}
