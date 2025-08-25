<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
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
            $messageBody = $message->getBody();
            $messageHeaders = $message->getHeaders();
            $partition = $message->getPartition();
            $offset = $message->getOffset();

            // Log the received message with detailed information
            Log::info("Kafka message received", [
                'topic' => $this->topic,
                'partition' => $partition,
                'offset' => $offset,
                'headers' => $messageHeaders,
                'body' => $messageBody,
                'timestamp' => now()->toISOString(),
                'consumer_group' => $this->consumerGroup
            ]);

            // Log message content in a structured way for better readability
            Log::channel('single')->info("=== KAFKA MESSAGE CONSUMED ===", [
                'topic' => $this->topic,
                'priority' => $this->topic === 'inbound_high' ? 'HIGH' : 'LOW',
                'message_details' => [
                    'partition' => $partition,
                    'offset' => $offset,
                    'timestamp' => now()->toISOString(),
                ],
                'headers' => $messageHeaders,
                'payload' => $messageBody,
            ]);

            // Additional processing can be added here
            $this->processMessage($messageBody, $messageHeaders);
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
     * Process the message (placeholder for future business logic)
     */
    protected function processMessage(array $body, array $headers): void
    {
        // For now, just log that we're processing the message
        Log::info("Processing message from topic: {$this->topic}", [
            'body_keys' => array_keys($body),
            'header_keys' => array_keys($headers),
            'priority' => $this->topic === 'inbound_high' ? 'HIGH' : 'LOW'
        ]);

        // Future processing logic can be added here:
        // - Database storage
        // - Email notifications
        // - API calls
        // - Queue jobs
        // etc.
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
