<?php

declare(strict_types=1);

namespace Modules\Health\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Health\Domain\MedicalRecord;
use Modules\Media\Http\MediaResource;

/** @property MedicalRecord $resource */
final class RecordResource extends JsonResource
{
    public const array RELATIONS = ['doctor.vet', 'protocol', 'attachments'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $record = $this->resource;

        return [
            'id' => $record->id,
            'kind' => $record->kind,
            'icon' => $record->kind->icon(),
            'title' => $record->title,
            'protocol' => $record->protocol ? ['id' => $record->protocol->id, 'name' => (string) $record->protocol->name] : null,
            'recorded_on' => $record->recorded_on->toDateString(),
            'next_due_on' => $record->next_due_on?->toDateString(),
            'visit_reason' => $record->visit_reason,
            'symptoms' => $record->symptoms,
            'diagnosis' => $record->diagnosis,
            'notes' => $record->notes,
            'advice' => $record->advice,
            'rx_url' => $record->rx_code === null ? null : config('pety.web_url').'/rx/'.$record->rx_code,
            'rx_code' => $record->rx_code,
            'prescriptions' => $record->prescriptions ?? [],
            'weight_kg' => $record->weight_kg === null ? null : (float) $record->weight_kg,
            'temperature' => $record->temperature === null ? null : (float) $record->temperature,
            'doctor' => $record->doctor ? new DoctorResource($record->doctor) : null,
            'attachments' => MediaResource::collection($record->attachments),
            'amends_id' => $record->amends_id,
            'sealed' => $record->isSealed(),
            'deleted_at' => $record->deleted_at,
        ];
    }
}
