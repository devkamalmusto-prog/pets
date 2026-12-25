<?php

declare(strict_types=1);

namespace Modules\Community\Http\Controllers;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Modules\Community\Application\People;
use Modules\Community\Http\Requests\PeopleRequest;
use Modules\Identity\Domain\User;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Shared\Http\ApiResponse;

final class PeopleController
{
    public function __invoke(PeopleRequest $request, People $people): JsonResponse
    {
        $me = $request->user();
        $query = match ($request->input('list')) {
            'suggested' => $people->suggested($me),
            'followers' => $people->followersOf($me),
            'following' => $people->followedBy($me),
            default => $people->find($me, $request->term()),
        };
        $page = $query->simplePaginate($request->perPage(), page: $request->integer('page', 1));
        /** @var Collection<int, User> $rows */
        $rows = $page->getCollection();

        return ApiResponse::ok($rows->map(static fn (User $person): array => [
            ...(new PersonResource($person))->resolve(),
            'governorate' => $person->governorate ? (string) $person->governorate->name : null,
            'followers_count' => $person->followers_count,
            'takes_messages' => $person->takesMessages(),
        ]), meta: ['page' => $page->currentPage(), 'has_more' => $page->hasMorePages()]);
    }
}
