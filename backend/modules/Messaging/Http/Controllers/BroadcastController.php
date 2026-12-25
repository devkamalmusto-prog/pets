<?php

declare(strict_types=1);

namespace Modules\Messaging\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Messaging\Application\DeliverBroadcast;
use Modules\Messaging\Domain\Broadcast;
use Modules\Messaging\Http\Requests\AudienceRequest;
use Modules\Messaging\Http\Requests\BroadcastRequest;
use Modules\Messaging\Http\Resources\BroadcastResource;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class BroadcastController
{
    public function index(ListRequest $request): JsonResponse
    {
        $page = Broadcast::query()->with(BroadcastResource::RELATIONS)->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, BroadcastResource::class);
    }

    /** How many people a message would reach, before it is sent. */
    public function audience(AudienceRequest $request): JsonResponse
    {
        return ApiResponse::ok(['people' => DeliverBroadcast::audience(new Broadcast($request->validated()))->count()]);
    }

    public function store(BroadcastRequest $request): JsonResponse
    {
        $broadcast = Broadcast::query()->create([...$request->fields(), 'author_id' => $request->user()->id])->refresh();
        DeliverBroadcast::dispatch($broadcast->id)->afterCommit();

        return ApiResponse::created(new BroadcastResource($broadcast->load(BroadcastResource::RELATIONS)), __('messaging::messages.broadcast_started'));
    }
}
