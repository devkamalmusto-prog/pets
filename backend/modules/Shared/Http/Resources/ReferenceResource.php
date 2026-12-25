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

    public static function using(ReferenceList $list): void
    {
        self::$list = $list;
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

        if ($pictures = self::$list->pictures($this->resource)) {
            $row['pictures'] = $pictures;
        }

        return $row;
    }
}
