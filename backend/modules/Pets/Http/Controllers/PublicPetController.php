<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Pets\Application\PetCard;
use Modules\Pets\Application\RecordScan;
use Modules\Pets\Domain\CardAudience;
use Modules\Pets\Domain\CareStay;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetSpotted;
use Modules\Pets\Domain\PetStatus;
use Modules\Pets\Domain\QrToken;
use Modules\Pets\Http\Requests\PetFilterRequest;
use Modules\Pets\Http\Requests\PingRequest;
use Modules\Pets\Http\Resources\CareStayResource;
use Modules\Pets\Http\Resources\PetSummaryResource;
use Modules\Search\Application\SearchPlatform;
use Modules\Shared\Http\ApiResponse;

use function Illuminate\Support\defer;

final class PublicPetController
{
    public function __construct(private readonly PetCard $card) {}

    /** Pets anyone may browse: up for adoption, or the public pets of one person or organization. */
    public function index(PetFilterRequest $request, SearchPlatform $search): JsonResponse
    {
        $page = Pet::query()
            ->with([...Pet::SUMMARY, 'governorate', 'city'])
            ->where('is_public', true)
            ->inArea($request->validated())
            ->when($request->input('owner'), fn (Builder $q, string $slug) => $q->whereNull('organization_id')->whereRelation('owner', 'slug', $slug))
            ->when($request->input('organization'), fn (Builder $q, string $slug) => $q->whereRelation('organization', 'slug', $slug))
            ->when($request->boolean('seeks_mate'), fn (Builder $q) => $q->where('seeks_mate', true)->whereNot('status', PetStatus::Memorial))
            ->when(! $request->hasAny(['owner', 'organization', 'seeks_mate']), fn (Builder $q) => $q->where('status', PetStatus::ForAdoption))
            ->when(PetStatus::tryFrom((string) $request->input('status')), fn (Builder $q, PetStatus $status) => $q->where('status', $status))
            ->when($request->input('species_id'), fn (Builder $q, string $id) => $q->where('species_id', $id))
            ->when($request->input('breed_id'), fn (Builder $q, string $id) => $q->where('breed_id', $id))
            ->when($request->input('gender'), fn (Builder $q, string $gender) => $q->where('gender', $gender))
            ->when($request->term(), fn (Builder $q, string $term) => $q->whereIn('pets.id', $search->idsOf('pet', $term)))
            ->when($request->boolean('photos'), fn (Builder $q) => $q->whereNotNull('photo_id'))
            ->when($request->input('age'), fn (Builder $q, string $age) => match ($age) {
                'young' => $q->where('birth_date', '>', today()->subYear()),
                'adult' => $q->whereBetween('birth_date', [today()->subYears(7), today()->subYear()]),
                default => $q->where('birth_date', '<', today()->subYears(7)),
            })
            ->orderByDesc('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, PetSummaryResource::class);
    }

    public function show(string $slug): JsonResponse
    {
        $pet = Pet::query()->where('slug', $slug)->where('is_public', true)->firstOrFail(['id']);

        return ApiResponse::ok($this->card->public($pet->id));
    }

    /** A scan works even for a pet hidden from search: the person is standing next to it. */
    public function scan(Request $request, string $code, RecordScan $record): JsonResponse
    {
        $qr = $this->token($code);
        $card = $this->card->public($qr->pet_id);
        defer(fn () => $record->handle($request, $qr, $card['status']));

        return ApiResponse::ok($card)->withHeaders(['X-Robots-Tag' => 'noindex']);
    }

    public function ping(PingRequest $request, string $code, RecordScan $record): JsonResponse
    {
        $qr = $this->token($code)->load('pet.owner');
        $fields = $request->fields();
        $record->handle($request, $qr, $qr->pet->status->value, $fields['location']);
        PetSpotted::dispatch($qr->pet, $fields['location'], $fields['phone'] ?? null, $fields['note'] ?? null);

        return ApiResponse::ok(message: __('pets::messages.location_sent'));
    }

    public function care(string $token): JsonResponse
    {
        $stay = CareStay::query()->open()->where('token', $token)->with('pet')->firstOrFail();

        return ApiResponse::ok([
            ...$this->card->build($stay->pet, CardAudience::Caretaker),
            'stay' => new CareStayResource($stay),
        ])->withHeaders(['X-Robots-Tag' => 'noindex']);
    }

    private function token(string $code): QrToken
    {
        return QrToken::query()->where('code', mb_strtoupper($code))->whereHas('pet')->firstOrFail();
    }
}
