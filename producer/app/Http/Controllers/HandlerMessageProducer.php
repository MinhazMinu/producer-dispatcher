<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use App\Services\KafkaProducerService;

class HandlerMessageProducer extends Controller
{
    protected KafkaProducerService $kafkaProducer;

    public function __construct(KafkaProducerService $kafkaProducer)
    {
        $this->kafkaProducer = $kafkaProducer;
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        /*
    "Source": "WHATSAPP",
    "TraceId": "687f844517058",
    "Sender": "8801847270265",
    "Timestamp": 1753187374,
    "Message": "No text message",
    "AttachmentId": ["1035020265451894", "2000938137328328", "1750897369133126", "1059971649635878", "1065174852416523"],
    "Attachments": [
        "https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=1035020265451894&ext=1753187688&hash=ARnBpM31zMy6CeAGs0vgoC6vHXS7KQDwHQOy7TfEiLQqSQ",
        "https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=2000938137328328&ext=1753187689&hash=ARkbjOmC3yU_78HsOL-omqCCZbstYgCzAxfT_0OH_cdfxQ",
        "https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=1750897369133126&ext=1753187690&hash=ARkDMaNPsdv7849Eb2hlMW6bO0ZEqiU7yowfW4Uu8ntLNQ",
        "https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=1059971649635878&ext=1753187691&hash=ARmi_d-tOZRaOU4vMb03rF6xM9YElC2LQGU-Svfe3i0TOA",
        "https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=1065174852416523&ext=1753187692&hash=ARl9tqeUjQKgiXU6CIziDTnAuAaUJxKe0N2ttYloMsVPXA"
    ],
    "Subject": "Final WhatsApp Batch"
        */

        // Get the authenticated handler
        $handler = $request->user();

        // Validate the request
        $validated = $request->validate([
            'source'        => ['required', Rule::enum(\App\Enums\HandlerType::class)],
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





        // Process the message and send to Kafka
        try {
            $success = $this->kafkaProducer->sendHandlerMessage(
                source: $validated['source'],
                traceId: $validated['traceId'],
                sender: $validated['sender'],
                timestamp: $validated['timestamp'],
                message: $validated['message'] ?? null,
                attachmentIds: $validated['attachmentId'] ?? [],
                attachments: $validated['attachments'] ?? [],
                subject: $validated['subject'] ?? null,
                handlerId: $handler->id,
                handlerName: $handler->name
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
}
