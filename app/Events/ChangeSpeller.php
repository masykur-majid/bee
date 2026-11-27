<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChangeSpeller
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $changeSpeller;
    /**
     * Create a new event instance.
     */
    public function __construct(string $changeSpeller)
    {
        $this->changeSpeller = $changeSpeller;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('change-speller'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ChangeSpeller';
    }
}
