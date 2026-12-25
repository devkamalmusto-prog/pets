<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Lineage\Application\CoupleRules;
use Modules\Lineage\Application\FamilyChart;
use Modules\Lineage\Application\LinkParent;
use Modules\Lineage\Application\RegisterLitter;
use Modules\Lineage\Domain\Litter;
use Modules\Lineage\Domain\Mating;
use Modules\Lineage\Domain\ParentClaim;
use Modules\Lineage\Domain\ParentRole;
use Modules\Lineage\Http\Requests\AnswerClaimRequest;
use Modules\Lineage\Http\Requests\LinkChildRequest;
use Modules\Lineage\Http\Requests\LinkParentRequest;
use Modules\Lineage\Http\Requests\LitterRequest;
use Modules\Lineage\Http\Resources\ClaimResource;
use Modules\Lineage\Http\Resources\MatingResource;
use Modules\Pets\Application\PetAccess;
use Modules\Pets\Application\PetCard;
use Modules\Pets\Domain\Gender;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\RequestStatus;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class LineageController
{
    public function __construct(private readonly PetAccess $access, private readonly FamilyChart $chart) {}

    public function tree(Request $request, string $id): JsonResponse
    {
        $pet = $this->access->managed($request->user(), $id);

        $chart = $this->chart->draw($pet);

        return ApiResponse::ok([
            ...$chart,
            'ancestors' => (object) $chart['ancestors'],
            'matings' => MatingResource::collection(Mating::query()->involving($pet->id)->whereIn('status', [RequestStatus::Pending, RequestStatus::Accepted])
                ->with(MatingResource::RELATIONS)->withCount('litters')->orderByRaw('met_on DESC NULLS FIRST')->limit(40)->get()),
            'pending' => ParentClaim::query()->where('pet_id', $pet->id)->where('status', RequestStatus::Pending)->pluck('role'),
            'litters' => Litter::query()->whereAny(['dam_id', 'sire_id'], $pet->id)->with(['dam:id,name', 'sire:id,name'])->orderByDesc('born_on')->limit(20)->get()->map(fn (Litter $litter): array => [
                'id' => $litter->id,
                'born_on' => $litter->born_on->toDateString(),
                'count' => count($litter->newborns),
                'confirmed' => $litter->confirmed_at !== null,
                'mate' => $litter->dam_id === $pet->id ? $litter->sire?->name : $litter->dam->name,
                'names' => array_column($litter->newborns, 'name'),
            ]),
        ]);
    }

    public function link(LinkParentRequest $request, string $id, LinkParent $link): JsonResponse
    {
        $pet = $this->access->writable($request->user(), $id);
        $role = ParentRole::from($request->validated('role'));
        $parent = $link->find($request->validated('parent_code'), $role, $pet->species_id, 'parent_code');
        $claim = $link->handle($request->user(), $pet, $parent, $role);

        return ApiResponse::created(null, __($claim ? 'lineage::messages.asked' : 'lineage::messages.linked'));
    }

    /** "This one is a son of mine." Its owner agrees first, unless it is the same person. */
    public function child(LinkChildRequest $request, string $id, LinkParent $link): JsonResponse
    {
        $parent = $this->access->writable($request->user(), $id, ['owner']);
        $role = CoupleRules::roleOf($parent, 'child_code');
        $child = $link->findChild($request->validated('child_code'), $parent, 'child_code');
        $claim = $link->handle($request->user(), $child, $parent, $role, 'child_code');

        return ApiResponse::created(null, __($claim ? 'lineage::messages.asked' : 'lineage::messages.linked'));
    }

    /** The owner of a parent may also say that a child is not of their pet. */
    public function disown(Request $request, string $id, string $child): JsonResponse
    {
        $parent = $this->access->managed($request->user(), $id);
        $pet = Pet::query()->whereAny(['sire_id', 'dam_id'], $parent->id)->findOrFail($child);
        $pet->update([$pet->sire_id === $parent->id ? 'sire_id' : 'dam_id' => null]);
        PetCard::forget($id);

        return ApiResponse::ok(message: __('lineage::messages.unlinked'));
    }

    public function unlink(Request $request, string $id, ParentRole $role): JsonResponse
    {
        $this->access->managed($request->user(), $id)->update([$role->column() => null]);
        PetCard::forget($id);

        return ApiResponse::ok(message: __('lineage::messages.unlinked'));
    }

    public function litter(LitterRequest $request, string $id, RegisterLitter $register): JsonResponse
    {
        $dam = $this->access->managed($request->user(), $id, ['owner']);
        if ($dam->gender === Gender::Male) {
            throw BusinessException::because('lineage::errors.not_dam', 409);
        }
        if ($dam->organization_id === null) {
            $this->access->ensureRoomForLitter($request->user(), $request->validated('born_on'), count($request->validated('newborns')));
        }

        $litter = $register->handle($request->user(), $dam, $request->validated());

        return ApiResponse::created(['id' => $litter->id, 'confirmed' => $litter->confirmed_at !== null], __($litter->confirmed_at ? 'lineage::messages.born' : 'lineage::messages.asked'));
    }

    public function claims(ListRequest $request): JsonResponse
    {
        $user = $request->user();
        $page = ParentClaim::query()
            ->where(fn (Builder $q) => $q->where('requested_by', $user->id)->orWhere('answer_by', $user->id))
            ->with(ClaimResource::RELATIONS)
            ->orderByDesc('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, ClaimResource::class);
    }

    public function answer(AnswerClaimRequest $request, string $id, LinkParent $link, RegisterLitter $litters): JsonResponse
    {
        $claim = ParentClaim::query()
            ->where('answer_by', $request->user()->id)
            ->with(['parent', 'pet', 'litter.dam.owner', 'requester'])
            ->findOrFail($id);
        $link->answer($claim, $request->boolean('approve'), $litters);

        return ApiResponse::ok(message: __('pets::messages.request_closed'));
    }
}
