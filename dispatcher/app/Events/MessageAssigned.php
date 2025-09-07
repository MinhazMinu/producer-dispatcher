<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageAssigned implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $messageId;
    public string $source;
    public int $agentId;
    public string $messageContent;
    public array $metadata;
    public string $conversationId;
    public string $priority;

    /**
     * Create a new event instance.
     */
    public function __construct(
        string $messageId,
        string $source,
        int $agentId,
        string $messageContent,
        array $metadata = [],
        string $conversationId = '',
        string $priority = 'normal'
    ) {
        $this->messageId = $messageId;
        $this->source = $source;
        $this->agentId = $agentId;
        $this->messageContent = $messageContent;
        $this->metadata = $metadata;
        $this->conversationId = $conversationId;
        $this->priority = $priority;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel("{$this->source}.{$this->agentId}"),
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'message_id' => $this->messageId,
            'source' => $this->source,
            'agent_id' => $this->agentId,
            'message_content' => $this->messageContent,
            'metadata' => $this->metadata,
            'conversation_id' => $this->conversationId,
            'priority' => $this->priority,
            'timestamp' => now()->toISOString(),
            'requires_ack' => true,
            'ack_channel' => 'ack.incoming', // Where App 2 should send acknowledgments
            'ack_timeout' => 300, // 5 minutes timeout
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'message.assigned';
    }
}
