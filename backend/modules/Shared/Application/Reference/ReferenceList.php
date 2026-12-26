<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Reference;

use Illuminate\Database\Eloquent\Builder;
use Modules\Shared\Domain\Model;

/**
 * A list the platform manages itself: governorates, breeds, vaccines, pages, roles and so on.
 * One definition gives the drop-down, the admin table, the form and its validation.
 */
abstract class ReferenceList
{
    abstract public function key(): string;

    /** @return class-string<Model> */
    abstract public function model(): string;

    /** Ability a person needs to manage the list. */
    abstract public function ability(): string;

    /** @return list<Field> */
    abstract public function fields(): array;

    /** Column that links a row to the list above it, e.g. a city to its governorate. */
    public function parent(): ?string
    {
        return null;
    }

    /** Key of the list above it. */
    public function above(): ?string
    {
        foreach ($this->fields() as $field) {
            if ($field->name === $this->parent()) {
                return $field->list();
            }
        }

        return null;
    }

    /** Whether anyone may read the list as drop-down options. */
    public function isPublic(): bool
    {
        return true;
    }

    /** Text column shown and searched. Translated columns are searched in every language. */
    public function label(): string
    {
        return 'name';
    }

    /** @return list<string> extra columns a drop-down option carries */
    public function optionColumns(): array
    {
        return [];
    }

    /** @return array<string, 'asc'|'desc'> */
    public function order(): array
    {
        return [$this->label() => 'asc'];
    }

    /**
     * Values the server fills in, never the form.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function generated(array $fields): array
    {
        return [];
    }

    /** @return Builder<Model> */
    public function query(): Builder
    {
        return ($this->model())::query();
    }

    /**
     * Rows offered in drop-downs. The admin table always shows them all.
     *
     * @return Builder<Model>
     */
    public function options(): Builder
    {
        return $this->query();
    }

    /**
     * The pictures a row names, so its form can show them.
     *
     * @return array<string, mixed>
     */
    public function pictures(Model $row): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function rules(?string $id): array
    {
        return array_merge(...array_map(fn (Field $field): array => $field->rules(), $this->fields()));
    }
}
