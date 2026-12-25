<?php

declare(strict_types=1);

namespace Modules\Tags\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Pets\Application\PetAccess;
use Modules\Shared\Http\ApiResponse;
use Modules\Tags\Application\SaveDesign;
use Modules\Tags\Domain\QrDesign;
use Modules\Tags\Http\Requests\SaveDesignRequest;
use Modules\Tags\Http\Resources\DesignResource;

final class DesignController
{
    public function __construct(private readonly PetAccess $access, private readonly SaveDesign $save) {}

    public function index(Request $request, string $id): JsonResponse
    {
        $designs = QrDesign::query()->with(QrDesign::PICTURES)->where('pet_id', $this->access->managed($request->user(), $id)->id)->orderByDesc('is_main')->orderByDesc('id')->get();

        return ApiResponse::ok(DesignResource::collection($designs));
    }

    public function store(SaveDesignRequest $request, string $id): JsonResponse
    {
        $design = $this->save->add($this->access->writable($request->user(), $id), $request->design());

        return ApiResponse::created(new DesignResource($design), __('tags::messages.saved'));
    }

    public function update(SaveDesignRequest $request, string $id, string $design): JsonResponse
    {
        return ApiResponse::ok(new DesignResource($this->save->change($this->find($request, $id, $design), $request->design())), __('tags::messages.saved'));
    }

    public function main(Request $request, string $id, string $design): JsonResponse
    {
        return ApiResponse::ok(new DesignResource($this->save->makeMain($this->find($request, $id, $design))), __('tags::messages.main'));
    }

    public function destroy(Request $request, string $id, string $design): JsonResponse
    {
        $this->save->remove($this->find($request, $id, $design));

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    private function find(Request $request, string $petId, string $designId): QrDesign
    {
        return QrDesign::query()->where('pet_id', $this->access->writable($request->user(), $petId)->id)->findOrFail($designId);
    }
}
