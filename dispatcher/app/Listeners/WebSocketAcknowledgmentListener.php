<?php

namespace App\Listeners;

use App\Services\MessageAcknowledgmentService;
use Illuminate\Support\Facades\Log;

class WebSocketAcknowledgmentListener
{
    public function __construct(
        private MessageAcknowledgmentService $ackService
    ) {}

    /**
     * Handle acknowledgment received from App 2 (Reverb server)
     */
    public function handle(array $acknowledgmentData): void
    {
        try {
            $messageId = $acknowledgmentData['message_id'] ?? null;
            $agentId = $acknowledgmentData['agent_id'] ?? null;
            $status = $acknowledgmentData['status'] ?? 'delivered';
            $errorMessage = $acknowledgmentData['error_message'] ?? null;

            if (!$messageId || !$agentId) {
                Log::warning('Invalid acknowledgment data received via WebSocket', $acknowledgmentData);
                return;
            }

            $success = $this->ackService->acknowledgeMessage(
                messageId: $messageId,
                agentId: (int) $agentId,
                status: $status,
                errorMessage: $errorMessage
            );

            if ($success) {
                Log::info('Message acknowledged via WebSocket', [
                    'message_id' => $messageId,
                    'agent_id' => $agentId,
                    'status' => $status,
                    'source' => 'websocket'
                ]);
            } else {
                Log::warning('Failed to acknowledge message via WebSocket', [
                    'message_id' => $messageId,
                    'agent_id' => $agentId,
                    'acknowledgment_data' => $acknowledgmentData
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Error processing WebSocket acknowledgment', [
                'error' => $e->getMessage(),
                'data' => $acknowledgmentData,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
