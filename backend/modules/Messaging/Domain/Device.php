<?php

declare(strict_types=1);

namespace Modules\Messaging\Domain;

use Modules\Shared\Domain\Model;

/**
 * One phone or browser that agreed to receive push messages.
 *
 * @property string $id
 * @property string $user_id
 * @property int $access_token_id signing out deletes the token, and the device goes with it
 * @property string $token
 * @property string $platform
 */
final class Device extends Model
{
    public const array PLATFORMS = ['android', 'ios', 'web'];
}
