<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Lineage\Application\RecordMating;
use Modules\Lineage\Domain\Mating;
use Modules\Lineage\Http\Requests\AnswerClaimRequest;
use Modules\Lineage\Http\Requests\MatingRequest;
use Modules\Lineage\Http\Resources\MatingResource;
use Modules\Pets\Application\PetAccess;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\QrToken;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class MatingController
{
    public function __construct(private readonly PetAccess $access, private readonly RecordMating $matings) {}

    /** Everything that asks something of this person, or that they asked of others. */
    public function index(ListRequest $request): JsonResponse
    {
        $user = $request->user();
        $page = Mating::query()->where(fn (Builder $q) => $q->where('requested_by', $user->id)->orWhere('answer_by', $user->id))
            ->with(MatingResource::RELATIONS)->withCount('litters')->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, MatingResource::class);
    }

    public function show(Request $request, string $mating): JsonResponse
    {
        return ApiResponse::ok($this->resource($this->find($request, $mating)));
    }

    public function store(MatingRequest $request, string $id): JsonResponse
    {
        $user = $request->user();
        $pet = $this->access->writable($user, $id, ['species']);
        $code = $request->validated('mate_code');
        $mate = $code === null
            ? $this->access->managed($user, $request->string('mate_id')->toString(), ['species', 'owner'])
            : QrToken::query()->where('code', mb_strtoupper($code))->whereHas('pet')->with(['pet.species', 'pet.owner'])->first()?->pet;
        if (! $mate instanceof Pet) {
            throw BusinessException::because('lineage::errors.no_pet', field: 'mate_code');
        }
        $mating = $this->matings->ask($user, $pet, $mate, $request->validated(), $code === null ? 'mate_id' : 'mate_code');

        return ApiResponse::created($this->resource($mating), __('lineage::messages.mating_'.$mating->status->value));
    }

    public function update(MatingRequest $request, string $mating): JsonResponse
    {
        $row = $this->matings->change($this->find($request, $mating), $request->validated('met_on'), $request->validated('note'));

        return ApiResponse::ok($this->resource($row), __('shared::messages.updated'));
    }

    public function answer(AnswerClaimRequest $request, string $mating): JsonResponse
    {
        $row = Mating::query()->where('answer_by', $request->user()->id)->with(MatingResource::RELATIONS)->findOrFail($mating);
        $this->matings->answer($row, $request->boolean('approve'));

        return ApiResponse::ok($this->resource($row), __('pets::messages.request_closed'));
    }

    public function destroy(Request $request, string $mating): JsonResponse
    {
        $this->matings->remove($this->find($request, $mating));

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    /** Both owners may read and change it. */
    private function find(Request $request, string $id): Mating
    {
        $mine = Pet::query()->managedBy($request->user())->select('id');

        return Mating::query()->where(fn (Builder $q) => $q->whereIn('male_id', $mine)->orWhereIn('female_id', clone $mine))
            ->with(MatingResource::RELATIONS)->withCount('litters')->findOrFail($id);
    }

    private function resource(Mating $mating): MatingResource
    {
        return new MatingResource($mating->loadMissing(MatingResource::RELATIONS));
    }
}
