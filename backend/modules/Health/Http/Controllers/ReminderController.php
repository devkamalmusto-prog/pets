<?php

declare(strict_types=1);

namespace Modules\Health\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Health\Application\VetVisit;
use Modules\Health\Domain\Reminder;
use Modules\Health\Http\Resources\ReminderResource;
use Modules\Pets\Application\PetAccess;
use Modules\Shared\Http\ApiResponse;

final class ReminderController
{
    public function __construct(private readonly PetAccess $access) {}

    /** The next appointments of all the person's pets, soonest first. */
    public function index(Request $request): JsonResponse
    {
        $reminders = Reminder::query()
            ->whereIn('pet_id', $this->access->query($request->user())->select('id'))
            ->with(['protocol', 'pet.species', 'pet.breed', 'pet.photo'])
            ->orderBy('due_on')->orderBy('id')->limit(30)->get();

        return ApiResponse::ok(ReminderResource::collection($reminders));
    }

    public function forPet(Request $request, string $id): JsonResponse
    {
        $reminders = Reminder::query()->where('pet_id', $this->access->managed($request->user(), $id)->id)
            ->with('protocol')->orderBy('due_on')->orderBy('id')->limit(50)->get();

        return ApiResponse::ok(ReminderResource::collection($reminders));
    }

    public function pin(Request $request, string $id, VetVisit $visits): JsonResponse
    {
        return ApiResponse::ok($visits->issuePin($this->access->managed($request->user(), $id, ['qr'])));
    }
}
