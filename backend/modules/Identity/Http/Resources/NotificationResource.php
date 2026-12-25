<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;
use Modules\Shared\Application\Say;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/** @property DatabaseNotification $resource */
final class NotificationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var array{key?: string, params?: array<string, string>, text?: array<string, string>, link: string, icon: string} $data */
        $data = $this->resource->getAttribute('data');

        return [
            'id' => $this->resource->id,
            'text' => isset($data['text']) ? (string) new TranslatedText($data['text']) : Say::in($data['key'] ?? '', $data['params'] ?? []),
            'link' => $data['link'],
            'icon' => $data['icon'],
            'read' => $this->resource->getAttribute('read_at') !== null,
            'created_at' => $this->resource->getAttribute('created_at'),
        ];
    }
}
