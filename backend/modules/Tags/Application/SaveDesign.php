<?php

declare(strict_types=1);

namespace Modules\Tags\Application;

use Illuminate\Support\Facades\DB;
use Modules\Pets\Application\PetCard;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Domain\BusinessException;
use Modules\Tags\Domain\QrDesign;

final class SaveDesign
{
    public function __construct(private readonly Settings $settings) {}

    /** @param array{name: string, look: array<string, string|int|null>, picture_id: string|null, backdrop_id: string|null} $fields */
    public function add(Pet $pet, array $fields): QrDesign
    {
        $count = QrDesign::query()->where('pet_id', $pet->id)->count();
        $most = $this->settings->int('tags.designs_per_pet');
        if ($count >= $most) {
            throw BusinessException::because('tags::errors.too_many', 409, meta: ['count' => $most]);
        }

        $design = QrDesign::query()->create([...$fields, 'pet_id' => $pet->id, 'is_main' => $count === 0])->refresh();
        PetCard::forget($pet->id);

        return $design;
    }

    /** @param array{name: string, look: array<string, string|int|null>, picture_id: string|null, backdrop_id: string|null} $fields */
    public function change(QrDesign $design, array $fields): QrDesign
    {
        $design->update($fields);
        PetCard::forget($design->pet_id);

        return $design;
    }

    public function makeMain(QrDesign $design): QrDesign
    {
        DB::transaction(function () use ($design): void {
            QrDesign::query()->where('pet_id', $design->pet_id)->where('is_main', true)->update(['is_main' => false]);
            $design->update(['is_main' => true]);
        });
        PetCard::forget($design->pet_id);

        return $design;
    }

    /** The next newest design takes the place of a deleted main one. */
    public function remove(QrDesign $design): void
    {
        DB::transaction(function () use ($design): void {
            $wasMain = $design->is_main;
            $design->update(['is_main' => false]);
            $design->delete();
            $next = $wasMain ? QrDesign::query()->where('pet_id', $design->pet_id)->orderByDesc('id')->first() : null;
            $next?->update(['is_main' => true]);
        });
        PetCard::forget($design->pet_id);
    }
}
