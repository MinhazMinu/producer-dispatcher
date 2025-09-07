<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageAcknowledged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $messageId;
    public string $conversationId;
    public int $agentId;
    public string $source;
    public string $status; // 'delivered', 'read', 'processed', 'failed'
    public ?string $errorMessage;

    /**
     * Create a new event instance.
     */
    public function __construct(
        string $messageId,
        string $conversationId,
        int $agentId,
        string $source,
        string $status = 'delivered',
        ?string $errorMessage = null
    ) {
        $this->messageId = $messageId;
        $this->conversationId = $conversationId;
        $this->agentId = $agentId;
        $this->source = $source;
        $this->status = $status;
        $this->errorMessage = $errorMessage;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel("system.acknowledgments"),
            new Channel("{$this->source}.{$this->agentId}.ack"),
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'message_id' => $this->messageId,
            'conversation_id' => $this->conversationId,
            'agent_id' => $this->agentId,
            'source' => $this->source,
            'status' => $this->status,
            'error_message' => $this->errorMessage,
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'message.acknowledged';
    }
}
