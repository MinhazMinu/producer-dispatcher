<?php

namespace App\Events;

use App\Listeners\WebSocketAcknowledgmentListener;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class IncomingAcknowledgment
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $acknowledgmentData;

    /**
     * Create a new event instance.
     */
    public function __construct(array $acknowledgmentData)
    {
        $this->acknowledgmentData = $acknowledgmentData;

        // Immediately handle the acknowledgment
        $listener = app(WebSocketAcknowledgmentListener::class);
        $listener->handle($acknowledgmentData);
    }
}
