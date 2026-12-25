<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Domain\Bill;
use Modules\Clinic\Domain\Practice;
use Modules\Clinic\Http\Resources\BillResource;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

/** What clinics billed a person. */
final class OwnerBillController
{
    private const array PET = ['pet.species', 'pet.breed', 'pet.photo'];

    public function index(ListRequest $request): JsonResponse
    {
        $page = Bill::query()->where('client_id', $request->user()->id)->with([...$this->practice(), ...self::PET])
            ->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, BillResource::class);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok(new BillResource(
            Bill::query()->where('client_id', $request->user()->id)->with([...$this->practice(), ...self::PET, 'receipts'])->findOrFail($id),
        ));
    }

    /** @return list<string> */
    private function practice(): array
    {
        return array_map(static fn (string $relation): string => "practice.{$relation}", Practice::RELATIONS);
    }
}
