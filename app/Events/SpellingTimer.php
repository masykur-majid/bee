<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SpellingTimer implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */

    public string $action; // 'start', 'pause', 'reset'
    public ?int $duration; // Optional duration in seconds

    public function __construct(string $action, ?int $duration = null)
    {
        $this->action = $action;
        $this->duration = $duration;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */


    public function broadcastOn(): array
    {
        return [
            new Channel('spelling-time'),
        ];
    }
    public function broadcastAs(): string
    {
        return 'SpellingTimer';
    }
}
