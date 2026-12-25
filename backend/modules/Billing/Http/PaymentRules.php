<?php

declare(strict_types=1);

namespace Modules\Billing\Http;

use Illuminate\Validation\Rule;
use Modules\Billing\Domain\PaymentMethod;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;

/** How it was paid. The same three fields end every purchase. */
final class PaymentRules
{
    public const array FIELDS = ['method_id', 'reference', 'receipt_id'];

    /** @return array<string, mixed> */
    public static function make(?string $methodId, string $buyerId): array
    {
        $needsReference = is_string($methodId) && preg_match('/^[0-9a-f-]{36}$/i', $methodId) === 1
            && PaymentMethod::query()->whereKey($methodId)->where('needs_reference', true)->exists();

        return [
            'method_id' => ['required', 'uuid', Rule::exists('payment_methods', 'id')->where('is_active', true)->withoutTrashed()],
            'reference' => [$needsReference ? 'required' : 'nullable', 'string', 'max:80'],
            'receipt_id' => MediaRules::one(MediaCollection::Receipt, $buyerId),
        ];
    }
}
