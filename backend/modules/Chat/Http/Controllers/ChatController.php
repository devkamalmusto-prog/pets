<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Chat\Application\Conversations;
use Modules\Chat\Application\SendMessage;
use Modules\Chat\Domain\Message;
use Modules\Chat\Domain\Participant;
use Modules\Chat\Http\Requests\ConversationsRequest;
use Modules\Chat\Http\Requests\MessagesRequest;
use Modules\Chat\Http\Requests\MuteRequest;
use Modules\Chat\Http\Requests\OpenChatRequest;
use Modules\Chat\Http\Requests\SendMessageRequest;
use Modules\Chat\Http\Resources\ConversationResource;
use Modules\Chat\Http\Resources\MessageResource;
use Modules\Directory\Domain\Organization;
use Modules\Identity\Domain\User;
use Modules\Shared\Application\Live;
use Modules\Shared\Http\ApiResponse;

final class ChatController
{
    public function __construct(private readonly Conversations $conversations, private readonly Live $live) {}

    public function index(ConversationsRequest $request): JsonResponse
    {
        $page = Participant::query()->of($request->user()->id)->select('conversation_participants.*')
            ->join('conversations', 'conversations.id', '=', 'conversation_participants.conversation_id')
            ->whereNull('hidden_at')->whereNotNull('conversations.last_at')
            // The inbox of one organization, for the people who answer in its name.
            ->when($request->input('place'), fn ($q, string $place) => $q->where('for_place', true)->where('conversations.organization_id', $place))
            ->when($request->input('status') === 'unread', fn ($q) => $q->where('unread', '>', 0))
            ->when($request->term(), function ($q, string $term) use ($request): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($any) => $any->whereHas('conversation.organization', fn ($place) => $place->where('name', 'ilike', $like))
                    ->orWhereHas('conversation.participants', fn ($one) => $one->whereNot('user_id', $request->user()->id)->whereHas('user', fn ($user) => $user->where('name', 'ilike', $like))));
            })
            ->with(ConversationResource::RELATIONS)->orderByDesc('conversations.last_at')->orderByDesc('conversation_participants.id')
            ->simplePaginate($request->perPage());

        return ApiResponse::ok(ConversationResource::collection($page->items()), meta: ['page' => $page->currentPage(), 'has_more' => $page->hasMorePages()]);
    }

    public function unread(Request $request): JsonResponse
    {
        return ApiResponse::ok(['unread' => Participant::query()->of($request->user()->id)->where('unread', '>', 0)->where('muted', false)->count()]);
    }

    public function open(OpenChatRequest $request): JsonResponse
    {
        $me = $request->user();
        $person = $request->filled('person_id') ? User::query()->findOrFail($request->string('person_id')->toString()) : null;
        $place = $request->filled('organization_id') ? $request->string('organization_id')->toString() : null;
        $conversation = match (true) {
            $place !== null && $person !== null && $request->boolean('as_place') => $this->conversations->fromPlace($me, $place, $person),
            $place !== null => $this->conversations->withPlace($me, Organization::query()->approved()->with('members')->findOrFail($place)),
            default => $this->conversations->withPerson($me, $person ?? abort(404)),
        };

        return ApiResponse::ok($this->resource($this->conversations->side($me, $conversation->id)));
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok($this->resource($this->conversations->side($request->user(), $id)));
    }

    /** Newest first. With "after", only what was missed since, in the order it was written. */
    public function messages(MessagesRequest $request, string $id): JsonResponse
    {
        $side = $this->conversations->side($request->user(), $id);
        $messages = Message::withTrashed()->where('conversation_id', $side->conversation_id)->with(MessageResource::RELATIONS);
        if ($request->filled('after')) {
            return ApiResponse::ok(MessageResource::collection($messages->where('id', '>', $request->input('after'))->orderBy('id')->limit(100)->get()));
        }

        return ApiResponse::page($messages->orderByDesc('id')->cursorPaginate($request->perPage()), MessageResource::class);
    }

    public function send(SendMessageRequest $request, string $id, SendMessage $send): JsonResponse
    {
        return ApiResponse::created(new MessageResource($send->handle($request->user(), $this->conversations->side($request->user(), $id), $request->validated())));
    }

    public function takeBack(Request $request, string $message, SendMessage $send): JsonResponse
    {
        $send->takeBack(Message::query()->where('sender_id', $request->user()->id)->with('conversation')->findOrFail($message));

        return ApiResponse::ok(message: __('chat::messages.taken_back'));
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $side = $this->conversations->side($request->user(), $id);
        $side->update(['unread' => 0, 'read_at' => now()]);
        $this->tellOthers($side, 'read', ['person_id' => $side->user_id, 'at' => $side->read_at]);

        return ApiResponse::ok();
    }

    public function typing(Request $request, string $id): JsonResponse
    {
        $side = $this->conversations->side($request->user(), $id);
        $this->tellOthers($side, 'typing', ['person_id' => $side->user_id]);

        return ApiResponse::ok();
    }

    public function mute(MuteRequest $request, string $id): JsonResponse
    {
        $this->conversations->side($request->user(), $id)->update($request->validated());

        return ApiResponse::ok(message: __($request->boolean('muted') ? 'chat::messages.muted' : 'chat::messages.unmuted'));
    }

    /** It leaves my list and comes back with the next message. */
    public function hide(Request $request, string $id): JsonResponse
    {
        $this->conversations->side($request->user(), $id)->update(['hidden_at' => now(), 'unread' => 0]);

        return ApiResponse::ok(message: __('chat::messages.hidden'));
    }

    /** @param array<string, mixed> $data */
    private function tellOthers(Participant $side, string $what, array $data): void
    {
        if ($this->live->isOn()) {
            $this->live->tell(array_values(array_diff($side->conversation->people(), [$side->user_id])), $what, ['conversation_id' => $side->conversation_id, ...$data]);
        }
    }

    private function resource(Participant $side): ConversationResource
    {
        return new ConversationResource($side->load(ConversationResource::RELATIONS));
    }
}
