<?php

declare(strict_types=1);

namespace Modules\Shared\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Shared\Application\Reference\ReferenceOptions;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Http\ApiResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class OptionsController
{
    public function __invoke(Request $request, string $list, ReferenceRegistry $registry, ReferenceOptions $options): JsonResponse
    {
        $definition = $registry->get($list);

        if (! $definition->isPublic()) {
            throw new NotFoundHttpException;
        }

        $data = $options->get(
            $definition,
            $request->string('parent')->toString() ?: null,
            $request->string('q')->limit(80, '')->toString() ?: null,
        );

        return ApiResponse::ok($data)->withHeaders(['Cache-Control' => 'public, max-age=300, stale-while-revalidate=86400']);
    }
}
