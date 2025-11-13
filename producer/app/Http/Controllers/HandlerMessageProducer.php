<?php

namespace App\Http\Controllers;

use App\Enums\HandlerType;
use App\Models\Handler;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use App\Services\KafkaProducerService;

class HandlerMessageProducer extends Controller
{
    protected KafkaProducerService $kafkaProducer;

    public function __construct() {}

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {

        // log full request
        Log::info('Received handler message:', ['request' => $request->all()]);



        // Validate the request
        $validated = $request->validate([
            'source'        => ['required', Rule::enum(\App\Enums\HandlerType::class)],
            'conversationId' => 'required',
            'conversationType' => 'required|string',
            'traceId'       => 'required|string',
            'sender'        => 'required|string',
            'timestamp'     => 'required|integer',
            'message'       => 'nullable|string',
            'subject'       => 'nullable|string',
            'messageId'     => 'required',
            'html_body'     => 'nullable',
            'cc'            => 'nullable',
        ]);




        // Get the authenticated handler
        $handler = Handler::where('name', $request->source)->first();

        // Set Kafka topic based on source
        try {
            $this->setKafkaTopic($validated['source']);
        } catch (\InvalidArgumentException $e) {
            Log::error('Invalid source type provided:', [
                'error' => $e->getMessage(),
                'source' => $validated['source']
            ]);
            return response()->json([
                'message' => 'Invalid source type provided',
                'error' => $e->getMessage(),
                'traceId' => $validated['traceId'] ?? null
            ], 400);
        }




        // Process the message and send to Kafka
        try {
            $success = $this->kafkaProducer->sendHandlerMessage(
                source: $validated['source'],
                conversationId: (string) $validated['conversationId'],
                conversationType: $validated['conversationType'],
                traceId: $validated['traceId'],
                sender: $validated['sender'],
                timestamp: $validated['timestamp'],
                message: $validated['message'] ?? null,
                attachmentIds: $validated['attachmentId'] ?? [],
                attachments: $validated['attachments'] ?? [],
                subject: $validated['subject'] ?? null,
                messageId: $validated['messageId'],
                handlerId: $handler->id ?? null,
                handlerName: $handler->name ?? null
            );

            if (!$success) {
                throw new \Exception('Failed to send message to Kafka');
            }

            return response()->json([
                'message' => 'Message received and queued successfully',
                'handler' => $handler->name,
                'traceId' => $validated['traceId'],
                'timestamp' => now()
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to process message:', [
                'error' => $e->getMessage(),
                'traceId' => $validated['traceId'] ?? 'unknown',
                'handler' => $handler->name ?? 'unknown'
            ]);

            return response()->json([
                'message' => 'Failed to process message',
                'error' => 'Internal server error',
                'traceId' => $validated['traceId'] ?? null
            ], 500);
        }
    }

    private function setKafkaTopic(string $source): void
    {
        $inbound_high = [HandlerType::WhatsApp, HandlerType::FacebookMessenger, HandlerType::Instagram, HandlerType::InstagramMessage];
        $inbound_low = [HandlerType::Website, HandlerType::CorporateApp, HandlerType::Email, HandlerType::Facebook, HandlerType::Instagram];
        $topic = '';
        if (in_array(HandlerType::from($source), $inbound_high)) {
            $topic = 'inbound_high';
        } elseif (in_array(HandlerType::from($source), $inbound_low)) {
            $topic = 'inbound_low';
        }

        if (empty($topic)) {
            throw new \InvalidArgumentException("Invalid source type for Kafka topic assignment");
        } else {

            $this->kafkaProducer = new KafkaProducerService($topic);
        }
    }
}
