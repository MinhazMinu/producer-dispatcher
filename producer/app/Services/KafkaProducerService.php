<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Junges\Kafka\Facades\Kafka;
use Junges\Kafka\Message\Message;

class KafkaProducerService
{
    protected string $topic;
    protected array $config;

    public function __construct(public string $HandlerTopic)
    {
        if (empty($HandlerTopic)) {
            throw new \InvalidArgumentException("HandlerTopic cannot be empty");
        }
        Log::info("KafkaProducerService initialized with topic: {$HandlerTopic}");
        $this->topic = $HandlerTopic;
    }

    /**
     * Send message to Kafka topic
     */
    public function sendMessage(array $messageData, array $headers = []): bool
    {
        try {
            $message = new Message(
                topicName: $this->topic,
                body: ['data' => $messageData],
                headers: $headers
            );

            Kafka::publish()
                ->withMessage($message)
                ->send();

            // Also log for debugging purposes
            Log::info('Kafka message sent successfully:', [
                'topic' => 'handler-messages',
                'message' => $messageData,
                'headers' => $headers
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send message to Kafka:', [
                'topic' => 'handler-messages',
                'error' => $e->getMessage(),
                'message' => $messageData
            ]);

            return false;
        }
    }

    /**
     * Send handler message to Kafka
     */
    public function sendHandlerMessage(
        string $source,
        string $traceId,
        string $conversationId,
        string $conversationType,
        string $sender,
        int $timestamp,
        ?string $message = null,
        array $attachmentIds = [],
        array $attachments = [],
        ?string $subject = null,
        int $messageId,
        ?int $handlerId = null,
        ?string $handlerName = null
    ): bool {
        $messagePayload = [
            'source' => $source,
            'traceId' => $traceId,
            'conversationId' => $conversationId,
            'conversationType' => $conversationType,
            'sender' => $sender,
            'timestamp' => $timestamp,
            'message' => $message ?? '',
            'attachmentId' => $attachmentIds,
            'attachments' => $attachments,
            'subject' => $subject ?? '',
            'messageId' => $messageId,
            'handlerId' => $handlerId,
            'handlerName' => $handlerName,
            'processedAt' => now()->toISOString(),
        ];

        $headers = [
            'source' => $source,
            'handler_id' => (string) $handlerId,
            'trace_id' => $traceId,
            'content_type' => 'application/json',
        ];

        return $this->sendMessage($messagePayload, $headers);
    }
}
