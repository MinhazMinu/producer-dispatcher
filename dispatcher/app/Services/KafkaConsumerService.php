<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Junges\Kafka\Facades\Kafka;
use Junges\Kafka\Contracts\ConsumerMessage;

class KafkaConsumerService
{
    protected string $topic;
    protected string $consumerGroup;

    public function __construct(string $topic, ?string $consumerGroup = null)
    {
        $this->topic = $topic;
        $this->consumerGroup = $consumerGroup ?? config('kafka.consumer_group_id', 'dispatcher-group');

        Log::info("KafkaConsumerService initialized", [
            'topic' => $this->topic,
            'consumer_group' => $this->consumerGroup
        ]);
    }

    /**
     * Start consuming messages from the topic
     */
    public function consume(): void
    {
        try {
            Log::info("Starting Kafka consumer", [
                'topic' => $this->topic,
                'consumer_group' => $this->consumerGroup
            ]);

            Kafka::consumer([
                $this->topic
            ])
                ->withConsumerGroupId($this->consumerGroup)
                ->withAutoCommit()
                ->withHandler(function (ConsumerMessage $message) {
                    return $this->handleMessage($message);
                })
                ->build()
                ->consume();
        } catch (\Exception $e) {
            Log::error("Error in Kafka consumer", [
                'topic' => $this->topic,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Sleep before retrying to avoid rapid failure loops
            sleep(config('kafka.sleep_on_error', 5));
        }
    }

    /**
     * Handle incoming messages
     */
    protected function handleMessage(ConsumerMessage $message): void
    {
        try {
            $this->logReceivedMessage($message);

            $data = $this->decodeMessageBody($message);
            if (!$data) {
                return;
            }

            if (!$this->validateRequiredFields($data, $message->getTopicName())) {
                return;
            }

            $agentId = $this->handleConversationTypeLogic($data);
            if ($agentId === null) {
                return;
            }

            $this->processValidatedMessage($data, $agentId);
        } catch (\Exception $e) {
            Log::error("Error processing Kafka message", [
                'topic' => $this->topic,
                'error' => $e->getMessage(),
                'message_body' => $message->getBody() ?? 'N/A',
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Log the received message details
     */
    protected function logReceivedMessage(ConsumerMessage $message): void
    {
        Log::info("Kafka message received", [
            'topic' => $message->getTopicName(),
            'partition' => $message->getPartition(),
            'offset' => $message->getOffset(),
            'headers' => $message->getHeaders(),
            'body' => $message->getBody(),
            'timestamp' => now()->toISOString(),
            'consumer_group' => $this->consumerGroup
        ]);
    }

    /**
     * Decode message body from JSON
     */
    protected function decodeMessageBody(ConsumerMessage $message): ?array
    {
        $messageBody = $message->getBody();
        $data = is_string($messageBody) ? json_decode($messageBody, true) : $messageBody;

        if (!$data) {
            Log::error("Failed to decode message body", [
                'topic' => $message->getTopicName(),
                'body' => $messageBody
            ]);
            return null;
        }

        // Check if data is nested under 'data' key and extract it
        if (isset($data['data']) && is_array($data['data'])) {
            return $data['data'];
        }

        return $data;
    }
    /**
     * Validate required fields in the message data
     */
    protected function validateRequiredFields(array $data, string $topic): bool
    {
        $requiredFields = ['source', 'conversationId', 'conversationType', 'traceId', 'sender', 'timestamp'];

        foreach ($requiredFields as $field) {
            if (!isset($data[$field])) {
                Log::error("Missing required field: {$field}", [
                    'topic' => $topic,
                    'data' => $data
                ]);
                return false;
            }
        }

        return true;
    }

    /**
     * Handle conversation type logic and return agent ID
     */
    protected function handleConversationTypeLogic(array $data): ?int
    {
        $conversationId = $data['conversationId'];
        $conversationType = $data['conversationType'];

        if ($conversationType === 'new') {
            return $this->handleNewConversation($conversationId, $data['traceId']);
        } elseif ($conversationType === 'old') {
            return $this->handleExistingConversation($conversationId, $data['traceId']);
        } else {
            Log::warning("Unknown conversation type", [
                'conversationType' => $conversationType,
                'conversationId' => $conversationId,
                'traceId' => $data['traceId']
            ]);
            return null;
        }
    }

    /**
     * Handle new conversation logic
     */
    protected function handleNewConversation(string $conversationId, string $traceId): int
    {
        // For new conversations, assign agent ID (currently hardcoded as 1)
        $agentId = 1; // This will be assigned programmatically later

        // Save to Redis: conversationId as key, agentId as value
        Redis::set("conversation:{$conversationId}", $agentId);

        // Verify the data was saved
        $savedAgentId = Redis::get("conversation:{$conversationId}");

        Log::info("New conversation saved to Redis", [
            'conversationId' => $conversationId,
            'agentId' => $agentId,
            'savedAgentId' => $savedAgentId,
            'traceId' => $traceId,
            'redis_key' => "conversation:{$conversationId}"
        ]);

        return $agentId;
    }

    /**
     * Handle existing conversation logic
     */
    protected function handleExistingConversation(string $conversationId, string $traceId): ?int
    {
        // For old conversations, fetch agent ID from Redis
        $agentId = Redis::get("conversation:{$conversationId}");

        if ($agentId) {
            Log::info("Retrieved agent for existing conversation", [
                'conversationId' => $conversationId,
                'agentId' => $agentId,
                'traceId' => $traceId,
                'redis_key' => "conversation:{$conversationId}"
            ]);
            return (int) $agentId;
        } else {
            Log::warning("No agent found for conversation", [
                'conversationId' => $conversationId,
                'traceId' => $traceId,
                'redis_key' => "conversation:{$conversationId}"
            ]);
            return null;
        }
    }
    protected function pushToRedis(array $message): void
    {
        try {
        } catch (\Exception $e) {
            Log::error("Failed to push message to Redis", [
                'error' => $e->getMessage()
            ]);
        }
    }
    protected function getPlatform(array $headers): string
    {
        return $headers['platform'] ?? 'unknown';
    }

    /**
     * Process the validated message with agent assignment
     */
    protected function processValidatedMessage(array $data, ?int $agentId): void
    {
        try {
            Log::info("Processing validated message", [
                'conversationId' => $data['conversationId'],
                'conversationType' => $data['conversationType'],
                'agentId' => $agentId,
                'traceId' => $data['traceId'],
                'sender' => $data['sender']
            ]);

            // Add your message processing logic here
            // For example, you might want to:
            // - Route the message to the assigned agent
            // - Store the message in a database
            // - Trigger notifications
            // - etc.

        } catch (\Exception $e) {
            Log::error("Error in processValidatedMessage", [
                'error' => $e->getMessage(),
                'data' => $data,
                'agentId' => $agentId
            ]);
        }
    }



    /**
     * Get topic name
     */
    public function getTopic(): string
    {
        return $this->topic;
    }

    /**
     * Get consumer group
     */
    public function getConsumerGroup(): string
    {
        return $this->consumerGroup;
    }
}
