<?php

declare(strict_types=1);

namespace Modules\Lineage\Application;

use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Lineage\Domain\Litter;
use Modules\Lineage\Domain\ParentClaim;
use Modules\Lineage\Domain\ParentRole;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\QrToken;
use Modules\Pets\Domain\RequestStatus;
use Modules\Shared\Domain\BusinessException;

final class LinkParent
{
    public function __construct(private readonly FamilyTree $tree, private readonly Notify $notify) {}

    /** Finds a parent by the code on its card, and checks that it can be one. */
    public function find(string $code, ParentRole $role, string $speciesId, string $field): Pet
    {
        $parent = QrToken::query()->where('code', mb_strtoupper($code))->with('pet.owner')->first()->pet
            ?? throw BusinessException::because('lineage::errors.no_pet', field: $field);

        if ($parent->species_id !== $speciesId) {
            throw BusinessException::because('lineage::errors.other_species', field: $field);
        }
        if ($parent->gender !== null && $parent->gender !== $role->gender()) {
            throw BusinessException::because("lineage::errors.not_{$role->value}", field: $field);
        }

        return $parent;
    }

    /** Links at once when both pets belong to the same person. Otherwise the other owner is asked first. */
    public function handle(User $user, Pet $pet, Pet $parent, ParentRole $role): ?ParentClaim
    {
        if ($parent->id === $pet->id || $this->tree->isAncestor($pet->id, $parent)) {
            throw BusinessException::because('lineage::errors.loop', field: 'parent_code');
        }
        if ($pet->birth_date !== null && $parent->birth_date !== null && $parent->birth_date->gte($pet->birth_date)) {
            throw BusinessException::because('lineage::errors.parent_younger', field: 'parent_code');
        }
        if ($parent->owner_id === $user->id) {
            $pet->update([$role->column() => $parent->id]);

            return null;
        }

        return $this->ask($user, $parent, $role, ['pet_id' => $pet->id], $pet->name);
    }

    /** @param array{pet_id?: string, litter_id?: string} $subject */
    public function ask(User $user, Pet $parent, ParentRole $role, array $subject, string $name): ParentClaim
    {
        $claim = ParentClaim::query()->firstOrCreate([...$subject, 'role' => $role, 'status' => RequestStatus::Pending], [
            'parent_id' => $parent->id,
            'requested_by' => $user->id,
        ]);
        $this->notify->handle($parent->owner, 'lineage::notifications.claimed', ['pet' => $name, 'parent' => $parent->name, 'person' => $user->name], '/app/requests', 'git-fork');

        return $claim->refresh();
    }

    public function answer(ParentClaim $claim, bool $approve, RegisterLitter $litters): void
    {
        if ($claim->status !== RequestStatus::Pending) {
            throw BusinessException::because('pets::errors.already_answered', 409);
        }

        $claim->update(['status' => $approve ? RequestStatus::Accepted : RequestStatus::Declined]);

        if ($approve && $claim->litter instanceof Litter) {
            $litters->confirm($claim->litter);
        } elseif ($approve) {
            $claim->pet?->update([$claim->role->column() => $claim->parent_id]);
        }

        $this->notify->handle(
            $claim->requester,
            'lineage::notifications.'.($approve ? 'approved' : 'declined'),
            ['parent' => $claim->parent->name],
            '/app/pets',
            $approve ? 'badge-check' : 'circle-x',
        );
    }
}
