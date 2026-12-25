<?php

declare(strict_types=1);

namespace Modules\Shared\Application;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;

/** One message to the private channel of each person. A live server that is down never breaks the request. */
final readonly class LiveEvent implements ShouldBroadcastNow, ShouldRescue
{
    /**
     * @param  list<string>  $people
     * @param  array<string, mixed>  $data
     */
    public function __construct(private array $people, private string $what, private array $data) {}

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return array_map(static fn (string $id): PrivateChannel => new PrivateChannel("person.{$id}"), $this->people);
    }

    public function broadcastAs(): string
    {
        return $this->what;
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return $this->data;
    }
}
