<?php

declare(strict_types=1);

namespace Modules\Billing\Domain;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Billing\Domain\Contracts\Priced;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * A package of pets for a number of months. A plan priced at zero is the free start every account gets once.
 *
 * @property TranslatedText $name
 * @property TranslatedText|null $summary
 * @property TranslatedText|null $features one per line
 * @property int|null $pet_limit no limit when empty
 * @property int $months
 * @property bool $is_featured
 * @property bool $is_active
 */
final class Plan extends Model implements HasDependents, Priced
{
    use Audited, HasOffer;

    protected function casts(): array
    {
        return [
            'name' => TranslatedText::class,
            'summary' => TranslatedText::class,
            'features' => TranslatedText::class,
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function dependents(): array
    {
        return ['subscriptions'];
    }

    public function isFree(): bool
    {
        return $this->price_usd <= 0.0;
    }

    /** @param Builder<Plan> $query */
    #[Scope]
    protected function onSale(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('price_usd');
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
