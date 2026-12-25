<?php

declare(strict_types=1);

namespace Modules\Ratings\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Identity\Application\Notify;
use Modules\Ratings\Application\RateSubject;
use Modules\Ratings\Domain\Rating;
use Modules\Ratings\Http\Requests\ReplyRequest;
use Modules\Ratings\Http\Resources\RatingResource;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Domain\Contracts\Rated;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class RatingController
{
    public function of(ListRequest $request, string $type, string $id): JsonResponse
    {
        $page = Rating::query()->where('subject_type', $type)->where('subject_id', $id)
            ->with(RatingResource::RELATIONS)->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, RatingResource::class);
    }

    public function reply(ReplyRequest $request, string $id, Notify $notify): JsonResponse
    {
        $rating = Rating::query()->with(['subject', ...RatingResource::RELATIONS])->findOrFail($id);
        $subject = $rating->subject;
        if (! $subject instanceof Rated || ! $subject->mayAnswerRatings($request->user()->id)) {
            throw BusinessException::because('ratings::errors.not_yours', 403);
        }
        $rating->update(['reply' => $request->validated('reply'), 'replied_at' => now()]);
        $notify->handle($rating->author, 'ratings::notifications.replied', ['name' => $request->user()->name], $subject->ratingsLink(), 'message-circle');

        return ApiResponse::ok(new RatingResource($rating), __('ratings::messages.replied'));
    }

    public function all(ListRequest $request): JsonResponse
    {
        $page = Rating::query()->when($request->trashed(), fn ($q) => $q->onlyTrashed())
            ->when($request->term(), fn ($q, string $term) => $q->where('words', 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->when($request->input('status') === 'low', fn ($q) => $q->where('stars', '<=', 2))
            ->with(RatingResource::RELATIONS)->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, RatingResource::class);
    }

    public function destroy(string $id, RateSubject $rate): JsonResponse
    {
        $rate->show(Rating::query()->with('subject')->findOrFail($id), visible: false);

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    public function restore(string $id, RateSubject $rate): JsonResponse
    {
        $rate->show(Rating::onlyTrashed()->with('subject')->findOrFail($id), visible: true);

        return ApiResponse::ok(message: __('shared::messages.restored'));
    }
}
