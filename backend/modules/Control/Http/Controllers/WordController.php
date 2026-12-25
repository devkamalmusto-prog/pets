<?php

declare(strict_types=1);

namespace Modules\Control\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Control\Http\Requests\SaveWordRequest;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Application\Words\EditedWords;
use Modules\Shared\Application\Words\WordCatalogue;
use Modules\Shared\Http\ApiResponse;

/** Every text of the platform. The site knows its own originals; this API sends the ones it writes itself. */
final class WordController
{
    public function index(EditedWords $words, WordCatalogue $catalogue): JsonResponse
    {
        return ApiResponse::ok([
            'originals' => $catalogue->all(),
            'edits' => ['ui' => (object) $words->of(EditedWords::SCREENS), 'api' => (object) $words->of(EditedWords::API)],
        ]);
    }

    public function update(SaveWordRequest $request, EditedWords $words, PlatformCache $cache): JsonResponse
    {
        $words->save($request->validated('scope'), $request->validated('key'), $request->validated('value'));
        $cache->clear(CacheArea::Pages);

        return ApiResponse::ok(message: __('control::messages.word_saved'));
    }
}
