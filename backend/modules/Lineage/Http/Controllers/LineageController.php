<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Lineage\Application\FamilyTree;
use Modules\Lineage\Application\LinkParent;
use Modules\Lineage\Application\RegisterLitter;
use Modules\Lineage\Domain\Litter;
use Modules\Lineage\Domain\ParentClaim;
use Modules\Lineage\Domain\ParentRole;
use Modules\Lineage\Http\Requests\AnswerClaimRequest;
use Modules\Lineage\Http\Requests\LinkParentRequest;
use Modules\Lineage\Http\Requests\LitterRequest;
use Modules\Lineage\Http\Resources\ClaimResource;
use Modules\Pets\Application\PetAccess;
use Modules\Pets\Domain\Gender;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\RequestStatus;
use Modules\Pets\Http\Resources\PetSummaryResource;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class LineageController
{
    public function __construct(private readonly PetAccess $access, private readonly FamilyTree $tree) {}

    public function tree(Request $request, string $id): JsonResponse
    {
        $pet = $this->access->managed($request->user(), $id);

        return ApiResponse::ok([
            'ancestors' => (object) array_map(fn (Pet $ancestor) => new PetSummaryResource($ancestor), $this->tree->ancestors($pet)),
            'siblings' => PetSummaryResource::collection($this->tree->siblings($pet)),
            'offspring' => PetSummaryResource::collection($this->tree->offspring($pet)),
            'pending' => ParentClaim::query()->where('pet_id', $pet->id)->where('status', RequestStatus::Pending)->pluck('role'),
            'litters' => $pet->gender === Gender::Female
                ? Litter::query()->where('dam_id', $pet->id)->orderByDesc('born_on')->limit(20)->get()->map(fn (Litter $litter): array => [
                    'id' => $litter->id,
                    'born_on' => $litter->born_on->toDateString(),
                    'count' => count($litter->newborns),
                    'confirmed' => $litter->confirmed_at !== null,
                ])
                : [],
        ]);
    }

    public function link(LinkParentRequest $request, string $id, LinkParent $link): JsonResponse
    {
        $pet = $this->access->managed($request->user(), $id);
        $role = ParentRole::from($request->validated('role'));
        $parent = $link->find($request->validated('parent_code'), $role, $pet->species_id, 'parent_code');
        $claim = $link->handle($request->user(), $pet, $parent, $role);

        return ApiResponse::created(null, __($claim ? 'lineage::messages.asked' : 'lineage::messages.linked'));
    }

    public function unlink(Request $request, string $id, ParentRole $role): JsonResponse
    {
        $this->access->managed($request->user(), $id)->update([$role->column() => null]);

        return ApiResponse::ok(message: __('lineage::messages.unlinked'));
    }

    public function litter(LitterRequest $request, string $id, RegisterLitter $register): JsonResponse
    {
        $dam = $this->access->managed($request->user(), $id, ['owner']);
        if ($dam->gender === Gender::Male) {
            throw BusinessException::because('lineage::errors.not_dam', 409);
        }

        $litter = $register->handle($request->user(), $dam, $request->validated());

        return ApiResponse::created(['id' => $litter->id, 'confirmed' => $litter->confirmed_at !== null], __($litter->confirmed_at ? 'lineage::messages.born' : 'lineage::messages.asked'));
    }

    public function claims(ListRequest $request): JsonResponse
    {
        $user = $request->user();
        $page = ParentClaim::query()
            ->where(fn (Builder $q) => $q->where('requested_by', $user->id)->orWhereRelation('parent', 'owner_id', $user->id))
            ->with(ClaimResource::RELATIONS)
            ->orderByDesc('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, ClaimResource::class);
    }

    public function answer(AnswerClaimRequest $request, string $id, LinkParent $link, RegisterLitter $litters): JsonResponse
    {
        $claim = ParentClaim::query()
            ->whereRelation('parent', 'owner_id', $request->user()->id)
            ->with(['parent', 'pet', 'litter.dam.owner', 'requester'])
            ->findOrFail($id);
        $link->answer($claim, $request->boolean('approve'), $litters);

        return ApiResponse::ok(message: __('pets::messages.request_closed'));
    }
}
