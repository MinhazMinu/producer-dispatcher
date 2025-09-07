<?php

namespace App\Services;

use App\Events\MessageAcknowledged;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Carbon\Carbon;

class MessageAcknowledgmentService
{
    const PENDING_KEY = 'pending_messages';
    const ACK_TIMEOUT = 300; // 5 minutes in seconds
    const MAX_RETRIES = 3;

    /**
     * Store message as pending acknowledgment
     */
    public function storePendingMessage(string $messageId, int $agentId, array $messageData): void
    {
        $pendingData = [
            'message_id' => $messageId,
            'agent_id' => $agentId,
            'message_data' => $messageData,
            'sent_at' => now()->toISOString(),
            'retry_count' => 0,
            'status' => 'sent',
            'expires_at' => now()->addSeconds(self::ACK_TIMEOUT)->toISOString()
        ];

        // Store in pending messages hash
        Redis::hSet(self::PENDING_KEY, $messageId, json_encode($pendingData));

        // Set expiration for automatic cleanup
        Redis::expire(self::PENDING_KEY, self::ACK_TIMEOUT + 60);

        Log::info("Message stored as pending acknowledgment", [
            'messageId' => $messageId,
            'agentId' => $agentId,
            'conversationId' => $messageData['conversationId'] ?? 'unknown',
            'expiresAt' => $pendingData['expires_at']
        ]);
    }

    /**
     * Acknowledge message delivery/processing
     */
    public function acknowledgeMessage(
        string $messageId,
        int $agentId,
        string $status = 'processed',
        ?string $errorMessage = null
    ): bool {
        // Get pending message data
        $pendingDataJson = Redis::hGet(self::PENDING_KEY, $messageId);

        if (!$pendingDataJson) {
            Log::warning("Attempted to acknowledge non-existent message", [
                'messageId' => $messageId,
                'agentId' => $agentId,
                'status' => $status
            ]);
            return false;
        }

        $pendingData = json_decode($pendingDataJson, true);

        // Verify agent ID matches
        if ($pendingData['agent_id'] !== $agentId) {
            Log::error("Agent ID mismatch for message acknowledgment", [
                'messageId' => $messageId,
                'expectedAgentId' => $pendingData['agent_id'],
                'actualAgentId' => $agentId
            ]);
            return false;
        }

        $messageData = $pendingData['message_data'];

        // Remove from pending messages
        Redis::hDel(self::PENDING_KEY, $messageId);

        // Remove from agent's message queue if status is processed
        if ($status === 'processed') {
            $this->removeFromAgentQueue($agentId, $messageData);
        }

        // Store acknowledgment history
        $this->storeAcknowledgmentHistory($messageId, $agentId, $messageData, $status, $errorMessage);

        // Broadcast acknowledgment
        try {
            event(new MessageAcknowledged(
                messageId: $messageId,
                conversationId: $messageData['conversationId'] ?? 'unknown',
                agentId: $agentId,
                source: $messageData['source'] ?? 'unknown',
                status: $status,
                errorMessage: $errorMessage
            ));

            Log::info("Message acknowledgment broadcasted", [
                'messageId' => $messageId,
                'agentId' => $agentId,
                'status' => $status,
                'conversationId' => $messageData['conversationId'] ?? 'unknown'
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to broadcast message acknowledgment", [
                'messageId' => $messageId,
                'agentId' => $agentId,
                'error' => $e->getMessage()
            ]);
        }

        Log::info("Message acknowledged successfully", [
            'messageId' => $messageId,
            'agentId' => $agentId,
            'status' => $status,
            'conversationId' => $messageData['conversationId'] ?? 'unknown'
        ]);

        return true;
    }

    /**
     * Remove message from agent's queue
     */
    protected function removeFromAgentQueue(int $agentId, array $messageData): void
    {
        $listKey = "agent:{$agentId}:messages";
        $messageJson = json_encode($messageData);

        // Remove the specific message from the list
        $removed = Redis::lRem($listKey, 1, $messageJson);

        if ($removed > 0) {
            Log::info("Message removed from agent queue", [
                'agentId' => $agentId,
                'listKey' => $listKey,
                'conversationId' => $messageData['conversationId'] ?? 'unknown'
            ]);
        } else {
            Log::warning("Message not found in agent queue for removal", [
                'agentId' => $agentId,
                'listKey' => $listKey,
                'conversationId' => $messageData['conversationId'] ?? 'unknown'
            ]);
        }
    }

    /**
     * Store acknowledgment history
     */
    protected function storeAcknowledgmentHistory(
        string $messageId,
        int $agentId,
        array $messageData,
        string $status,
        ?string $errorMessage
    ): void {
        $historyKey = "ack_history:{$messageId}";
        $historyData = [
            'message_id' => $messageId,
            'agent_id' => $agentId,
            'conversation_id' => $messageData['conversationId'] ?? 'unknown',
            'source' => $messageData['source'] ?? 'unknown',
            'status' => $status,
            'error_message' => $errorMessage,
            'acknowledged_at' => now()->toISOString(),
            'original_message' => $messageData
        ];

        Redis::setex($historyKey, 86400, json_encode($historyData)); // Store for 24 hours

        Log::debug("Acknowledgment history stored", [
            'messageId' => $messageId,
            'historyKey' => $historyKey,
            'status' => $status
        ]);
    }

    /**
     * Check for expired pending messages and handle retries
     */
    public function handleExpiredMessages(): void
    {
        $pendingMessages = Redis::hGetAll(self::PENDING_KEY);
        $now = now();

        foreach ($pendingMessages as $messageId => $pendingDataJson) {
            $pendingData = json_decode($pendingDataJson, true);
            $expiresAt = Carbon::parse($pendingData['expires_at']);

            if ($now->gt($expiresAt)) {
                $this->handleExpiredMessage($messageId, $pendingData);
            }
        }
    }

    /**
     * Handle a single expired message
     */
    protected function handleExpiredMessage(string $messageId, array $pendingData): void
    {
        $retryCount = $pendingData['retry_count'] ?? 0;
        $agentId = $pendingData['agent_id'];
        $messageData = $pendingData['message_data'];

        if ($retryCount < self::MAX_RETRIES) {
            // Retry the message
            $this->retryMessage($messageId, $pendingData);
        } else {
            // Mark as failed and remove from pending
            $this->failMessage($messageId, $pendingData);
        }
    }

    /**
     * Retry sending a message
     */
    protected function retryMessage(string $messageId, array $pendingData): void
    {
        $pendingData['retry_count']++;
        $pendingData['status'] = 'retrying';
        $pendingData['last_retry_at'] = now()->toISOString();
        $pendingData['expires_at'] = now()->addSeconds(self::ACK_TIMEOUT)->toISOString();

        // Update pending message
        Redis::hSet(self::PENDING_KEY, $messageId, json_encode($pendingData));

        // Re-broadcast the message assignment
        try {
            $messageData = $pendingData['message_data'];
            event(new \App\Events\MessageAssigned(
                messageId: $messageId,
                source: $messageData['source'],
                agentId: (int) $pendingData['agent_id'],
                messageContent: $messageData['content'] ?? '',
                metadata: $messageData['metadata'] ?? [],
                conversationId: $messageData['conversationId'] ?? '',
                priority: $messageData['priority'] ?? 'normal'
            ));

            Log::warning("Message retried due to timeout", [
                'messageId' => $messageId,
                'agentId' => $pendingData['agent_id'],
                'retryCount' => $pendingData['retry_count'],
                'conversationId' => $messageData['conversationId'] ?? 'unknown'
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to retry message", [
                'messageId' => $messageId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Mark message as failed
     */
    protected function failMessage(string $messageId, array $pendingData): void
    {
        $agentId = $pendingData['agent_id'];
        $messageData = $pendingData['message_data'];

        // Remove from pending
        Redis::hDel(self::PENDING_KEY, $messageId);

        // Store failure acknowledgment
        $this->storeAcknowledgmentHistory(
            $messageId,
            $agentId,
            $messageData,
            'failed',
            "Message expired after {$pendingData['retry_count']} retries"
        );

        // Broadcast failure
        try {
            event(new MessageAcknowledged(
                messageId: $messageId,
                conversationId: $messageData['conversationId'] ?? 'unknown',
                agentId: $agentId,
                source: $messageData['source'] ?? 'unknown',
                status: 'failed',
                errorMessage: "Message expired after {$pendingData['retry_count']} retries"
            ));
        } catch (\Exception $e) {
            Log::error("Failed to broadcast message failure", [
                'messageId' => $messageId,
                'error' => $e->getMessage()
            ]);
        }

        Log::error("Message marked as failed after retries", [
            'messageId' => $messageId,
            'agentId' => $agentId,
            'retryCount' => $pendingData['retry_count'],
            'conversationId' => $messageData['conversationId'] ?? 'unknown'
        ]);
    }

    /**
     * Get pending messages for an agent
     */
    public function getPendingMessagesForAgent(int $agentId): array
    {
        $pendingMessages = Redis::hGetAll(self::PENDING_KEY);
        $agentMessages = [];

        foreach ($pendingMessages as $messageId => $pendingDataJson) {
            $pendingData = json_decode($pendingDataJson, true);

            if ($pendingData['agent_id'] === $agentId) {
                $agentMessages[] = [
                    'message_id' => $messageId,
                    'sent_at' => $pendingData['sent_at'],
                    'retry_count' => $pendingData['retry_count'],
                    'status' => $pendingData['status'],
                    'expires_at' => $pendingData['expires_at'],
                    'conversation_id' => $pendingData['message_data']['conversationId'] ?? 'unknown'
                ];
            }
        }

        return $agentMessages;
    }

    /**
     * Get acknowledgment statistics
     */
    public function getAcknowledgmentStats(): array
    {
        $pendingMessages = Redis::hGetAll(self::PENDING_KEY);

        $stats = [
            'total_pending' => count($pendingMessages),
            'by_status' => [],
            'by_agent' => [],
            'expired_count' => 0,
            'acknowledgment_flow' => 'websocket' // Indicate this is WebSocket-based
        ];

        $now = now();

        foreach ($pendingMessages as $messageId => $pendingDataJson) {
            $pendingData = json_decode($pendingDataJson, true);
            $status = $pendingData['status'] ?? 'unknown';
            $agentId = $pendingData['agent_id'] ?? 'unknown';
            $expiresAt = Carbon::parse($pendingData['expires_at']);

            // Count by status
            if (!isset($stats['by_status'][$status])) {
                $stats['by_status'][$status] = 0;
            }
            $stats['by_status'][$status]++;

            // Count by agent
            if (!isset($stats['by_agent'][$agentId])) {
                $stats['by_agent'][$agentId] = 0;
            }
            $stats['by_agent'][$agentId]++;

            // Count expired
            if ($now->gt($expiresAt)) {
                $stats['expired_count']++;
            }
        }

        return $stats;
    }

    /**
     * Simulate receiving acknowledgment from App 2 (for testing)
     */
    public function simulateWebSocketAcknowledgment(string $messageId, int $agentId, string $status = 'processed'): bool
    {
        return $this->acknowledgeMessage($messageId, $agentId, $status);
    }
}
