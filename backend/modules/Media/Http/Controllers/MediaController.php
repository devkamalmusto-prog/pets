<?php

declare(strict_types=1);

namespace Modules\Media\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Media\Application\StoreUpload;
use Modules\Media\Domain\Media;
use Modules\Media\Http\MediaResource;
use Modules\Media\Http\Requests\UploadRequest;
use Modules\Shared\Http\ApiResponse;

final class MediaController
{
    public function store(UploadRequest $request, StoreUpload $store): JsonResponse
    {
        $media = $store->handle($request->file('file'), $request->collection(), $request->user('sanctum')?->getKey());

        return ApiResponse::created(new MediaResource($media));
    }

    /** Only a file that no record uses yet can be taken back by its uploader. */
    public function destroy(Request $request, string $id): JsonResponse
    {
        Media::query()->where('uploader_id', $request->user()->getKey())->whereNull('attachable_id')->findOrFail($id)->delete();

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }
}
