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
            $messageBody = $message->getBody();
            $messageHeaders = $message->getHeaders();
            $partition = $message->getPartition();
            $offset = $message->getOffset();
            $topic = $message->getTopicName();

            // Log the received message with detailed information
            Log::info("Kafka message received", [
                'topic' => $topic,
                'partition' => $partition,
                'offset' => $offset,
                'headers' => $messageHeaders,
                'body' => $messageBody,
                'timestamp' => now()->toISOString(),
                'consumer_group' => $this->consumerGroup
            ]);


            // consumer should consume a message like this:
            // Validate the request
            /*$validated = $request->validate([
            'source'        => ['required', Rule::enum(\App\Enums\HandlerType::class)],
            'conversationId'=> 'required|string',
            'conversationType' => 'required|string',
            'traceId'       => 'required|string',
            'sender'        => 'required|string',
            'timestamp'     => 'required|integer',
            'message'       => 'nullable|string',
            'attachmentId'  => 'nullable|array',
            'attachmentId.*' => 'string',
            'attachments'   => 'nullable|array',
            'attachments.*' => 'url',
            'subject'       => 'nullable|string',
            ]);
            */
        } catch (\Exception $e) {
            Log::error("Error processing Kafka message", [
                'topic' => $this->topic,
                'error' => $e->getMessage(),
                'message_body' => $message->getBody() ?? 'N/A',
                'trace' => $e->getTraceAsString()
            ]);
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
