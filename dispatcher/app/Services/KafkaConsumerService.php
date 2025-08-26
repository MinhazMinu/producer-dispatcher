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
                'topic' => $this->topic,
                'partition' => $partition,
                'offset' => $offset,
                'headers' => $messageHeaders,
                'body' => $messageBody,
                'timestamp' => now()->toISOString(),
                'consumer_group' => $this->consumerGroup
            ]);


            // Structure the message for WebSocket delivery
            $websocketMessage = [
                'id' => uniqid('msg_', true),
                'type' => $this->getMessageType($topic),
                'platform' => $this->getPlatform($messageHeaders),
                'timestamp' => now()->toISOString(),
                'data' => $messageBody,
                'headers' => $messageHeaders,
                'priority' => $topic === 'inbound_high' ? 'high' : 'normal'
            ];

            // Push to Redis for WebSocket consumption
            $this->pushToRedis($websocketMessage);

            Log::info("Message queued for WebSocket delivery", [
                'message_id' => $websocketMessage['id'],
                'platform' => $websocketMessage['platform'],
                'type' => $websocketMessage['type']
            ]);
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

            //Use priority queues based on message priority
            $queueName = $message['priority'] === 'high'
                ? 'websocket:messages:high'
                : 'websocket:messages:low';

            Redis::lpush($queueName, json_encode($message));
        } catch (\Exception $e) {
            Log::error("Failed to push message to Redis", [
                'message_id' => $message['id'] ?? 'unknown',
                'error' => $e->getMessage()
            ]);
        }
    }

    protected function getMessageType(string $topic): string
    {
        return match ($topic) {
            'inbound_high' => 'chat_message_high',
            'inbound_low' => 'chat_message_low',
            default => 'chat_message'
        };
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
