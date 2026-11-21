<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class RecordingChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public int $recordingId) {}

    public function broadcastOn(): Channel
    {
        return new Channel('recordings');
    }

    /**
     * Keep the socket message tiny. Inertia reloads the page props itself, and
     * Reverb drops messages above its max size when the full transcript is sent.
     *
     * @return array{id: int}
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->recordingId,
        ];
    }
}
