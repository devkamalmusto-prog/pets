<?php

declare(strict_types=1);

namespace Modules\Shared\Http\Resources;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Shared\Application\Reference\ReferenceList;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\GeoPoint;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/** @property Model $resource */
final class ReferenceResource extends JsonResource
{
    private static ReferenceList $list;

    /** @var array<string, string> */
    private static array $above = [];

    /** @param array<string, string> $above names of what stands above the rows, by id */
    public static function using(ReferenceList $list, array $above = []): void
    {
        self::$list = $list;
        self::$above = $above;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $row = [
            'id' => $this->resource->getKey(),
            'label' => (string) $this->resource->getAttribute(self::$list->label()),
            'deleted_at' => $this->resource->deleted_at,
        ];

        foreach (self::$list->fields() as $field) {
            $value = $this->resource->getAttribute($field->name);
            // The form edits every language at once, so translated text goes out whole.
            $row[$field->name] = match (true) {
                $value instanceof TranslatedText => $value->values,
                $value instanceof GeoPoint => $value->toArray(),
                $value instanceof CarbonInterface => $value->toDateString(),
                default => $value,
            };
        }

        if (self::$above !== []) {
            $row['above'] = self::$above[$this->resource->getAttribute((string) self::$list->parent())] ?? null;
        }
        if ($pictures = self::$list->pictures($this->resource)) {
            $row['pictures'] = $pictures;
        }

        return $row;
    }
}
