<?php

declare(strict_types=1);

namespace Modules\Messaging\Domain;

use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * How one channel is connected. The whole set is encrypted, because it holds passwords and keys.
 *
 * @property string $id
 * @property Channel $channel
 * @property array<string, mixed> $values
 * @property int $revision counts the changes, so the audit log shows each one without its secrets
 */
final class ChannelSettings extends Model
{
    use Audited;

    protected $table = 'messaging_channels';

    protected $hidden = ['values'];

    protected function casts(): array
    {
        return ['channel' => Channel::class, 'values' => 'encrypted:array'];
    }
}
