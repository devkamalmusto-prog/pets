<?php

declare(strict_types=1);

namespace Modules\Tags\Domain;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Billing\Domain\Contracts\Priced;
use Modules\Billing\Domain\HasOffer;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * Something the platform prints a code on: a neck band, a metal tag, a card.
 *
 * @property TranslatedText $name
 * @property TranslatedText|null $summary
 * @property string $icon
 * @property string $shape
 * @property bool $is_active
 */
final class PrintProduct extends Model implements HasDependents, Priced
{
    use Audited, HasOffer;

    protected function casts(): array
    {
        return ['name' => TranslatedText::class, 'summary' => TranslatedText::class, 'is_active' => 'boolean'];
    }

    public function dependents(): array
    {
        return ['orders'];
    }

    /** @param Builder<PrintProduct> $query */
    #[Scope]
    protected function onSale(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('price_usd');
    }

    /** @return HasMany<PrintOrder, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(PrintOrder::class, 'product_id');
    }
}
