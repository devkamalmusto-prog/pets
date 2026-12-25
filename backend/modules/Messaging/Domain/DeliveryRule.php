<?php

declare(strict_types=1);

namespace Modules\Messaging\Domain;

use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * Whether one kind of notification also goes out as a push message or an email.
 *
 * @property string $id
 * @property string $key
 * @property bool $push
 * @property bool $mail
 */
final class DeliveryRule extends Model
{
    use Audited;

    protected function casts(): array
    {
        return ['push' => 'boolean', 'mail' => 'boolean'];
    }
}
