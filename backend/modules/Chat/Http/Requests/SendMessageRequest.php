<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Shared\Http\ApiRequest;

final class SendMessageRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'key' => ['required', 'uuid'],
            'body' => ['nullable', 'required_without_all:sticker_id,attachments,link', 'string', 'max:2000'],
            'sticker_id' => ['nullable', 'uuid', Rule::exists('stickers', 'id')->withoutTrashed()],
            'link' => ['nullable', 'array:to,title'],
            'link.to' => ['required_with:link', 'string', 'max:160', 'regex:#^/[a-z0-9][a-z0-9/_?=&%.-]*$#i'],
            'link.title' => ['required_with:link', 'string', 'max:120'],
            'reply_to_id' => ['nullable', 'uuid', Rule::exists('chat_messages', 'id')->where('conversation_id', $this->route('id'))->withoutTrashed()],
            ...MediaRules::many('attachments', MediaCollection::Chat, $this->user()->getKey(), max: 6),
        ];
    }
}
