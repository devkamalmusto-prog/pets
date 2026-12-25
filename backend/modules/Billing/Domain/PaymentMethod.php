<?php

declare(strict_types=1);

namespace Modules\Billing\Domain;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * @property TranslatedText $name
 * @property TranslatedText|null $instructions
 * @property string $icon
 * @property bool $needs_reference
 * @property bool $is_active
 */
final class PaymentMethod extends Model implements HasDependents
{
    use Audited;

    protected function casts(): array
    {
        return ['name' => TranslatedText::class, 'instructions' => TranslatedText::class, 'needs_reference' => 'boolean', 'is_active' => 'boolean'];
    }

    public function dependents(): array
    {
        return ['payments'];
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'method_id');
    }
}
