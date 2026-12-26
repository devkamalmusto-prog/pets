<?php

declare(strict_types=1);

namespace Modules\Shared\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;
use Modules\Shared\Application\Reference\ReferenceOptions;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Application\TrashBin;
use Modules\Shared\Domain\Model;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;
use Modules\Shared\Http\Requests\SaveReferenceRequest;
use Modules\Shared\Http\Resources\ReferenceResource;

/** One admin CRUD for every managed list. */
final class ReferenceController
{
    public function __construct(private readonly ReferenceRegistry $registry, private readonly TrashBin $trash, private readonly ReferenceOptions $options) {}

    public function lists(): JsonResponse
    {
        $lists = array_filter($this->registry->all(), fn (ReferenceList $list): bool => Gate::allows($list->ability()));

        return ApiResponse::ok(array_values(array_map(fn (ReferenceList $list): array => [
            'key' => $list->key(),
            'label' => $list->label(),
            'parent' => $list->parent(),
            'fields' => array_map(fn (Field $field): array => $field->schema(), $list->fields()),
        ], $lists)));
    }

    public function index(ListRequest $request, string $list): JsonResponse
    {
        $definition = $this->authorized($list);
        $label = $definition->label();

        $page = $definition->query()
            ->when($request->trashed(), fn (Builder $q) => $q->onlyTrashed())
            ->when($request->term(), fn (Builder $q, string $term) => $q->whereRaw("{$label}::text ILIKE ?", ['%'.addcslashes($term, '%_\\').'%']))
            ->when($request->input('parent') && $definition->parent(), fn (Builder $q) => $q->where((string) $definition->parent(), $request->input('parent')))
            ->orderByDesc('id')
            ->cursorPaginate($request->perPage());

        ReferenceResource::using($definition, $this->registry->above($definition, $page->items()));

        return ApiResponse::page($page, ReferenceResource::class);
    }

    public function show(string $list, string $id): JsonResponse
    {
        $definition = $this->authorized($list);
        ReferenceResource::using($definition);

        return ApiResponse::ok(new ReferenceResource($definition->query()->findOrFail($id)));
    }

    public function store(SaveReferenceRequest $request, string $list): JsonResponse
    {
        $definition = $request->list();
        $fields = $request->fields();
        $record = ($definition->model())::query()->create([...$fields, ...$definition->generated($fields)]);

        return $this->saved($definition, $record->refresh(), 'created', 201);
    }

    public function update(SaveReferenceRequest $request, string $list, string $id): JsonResponse
    {
        $definition = $request->list();
        $record = $definition->query()->findOrFail($id);
        $record->update($request->fields());

        return $this->saved($definition, $record, 'updated');
    }

    public function destroy(string $list, string $id): JsonResponse
    {
        $definition = $this->authorized($list);
        $definition->query()->findOrFail($id)->delete();
        $this->options->forget();

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    public function restore(string $list, string $id): JsonResponse
    {
        $definition = $this->authorized($list);

        return $this->saved($definition, $this->trash->restore($definition->query(), $id), 'restored');
    }

    public function purge(string $list, string $id): JsonResponse
    {
        $this->trash->purge($this->authorized($list)->query(), $id);

        return ApiResponse::ok(message: __('shared::messages.purged'));
    }

    private function authorized(string $key): ReferenceList
    {
        $list = $this->registry->get($key);
        Gate::authorize($list->ability());

        return $list;
    }

    private function saved(ReferenceList $list, Model $record, string $message, int $status = 200): JsonResponse
    {
        $this->options->forget();
        ReferenceResource::using($list);

        return ApiResponse::ok(new ReferenceResource($record), __("shared::messages.{$message}"), status: $status);
    }
}
