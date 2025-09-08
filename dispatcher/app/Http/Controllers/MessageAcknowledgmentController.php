<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;

class MessageAcknowledgmentController extends Controller
{
    /**
     * Handle message acknowledgment from agent app
     */
    public function acknowledge(Request $request): JsonResponse
    {
        try {
            // Validate the request
            $validator = Validator::make($request->all(), [
                'agentId' => 'required|string|max:255',
                'conversationId' => 'required|string|max:255',
                'status' => 'required|string|in:received,failed',
                'messageId' => 'nullable|string|max:255',
                'timestamp' => 'nullable|string',
                'traceId' => 'nullable|string|max:255'
            ]);

            if ($validator->fails()) {
                Log::warning("Invalid acknowledgment request", [
                    'errors' => $validator->errors(),
                    'request_data' => $request->all()
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Invalid request data',
                    'errors' => $validator->errors()
                ], 400);
            }

            $validated = $validator->validated();
            $agentId = $validated['agentId'];
            $conversationId = $validated['conversationId'];
            $status = $validated['status'];

            Log::info("Acknowledgment received", [
                'agentId' => $agentId,
                'conversationId' => $conversationId,
                'status' => $status,
                'traceId' => $validated['traceId'] ?? null
            ]);

            if ($status === 'received') {
                // Remove message from Redis queue
                $removed = $this->removeMessageFromRedis($agentId, $conversationId, $validated);

                if ($removed) {
                    Log::info("Message acknowledged and removed from Redis", [
                        'agentId' => $agentId,
                        'conversationId' => $conversationId,
                        'traceId' => $validated['traceId'] ?? null
                    ]);

                    return response()->json([
                        'success' => true,
                        'message' => 'Message acknowledged and removed from queue'
                    ]);
                } else {
                    Log::warning("Message not found in Redis queue", [
                        'agentId' => $agentId,
                        'conversationId' => $conversationId,
                        'traceId' => $validated['traceId'] ?? null
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Message not found in queue'
                    ], 404);
                }
            } else {
                // Handle failed status - maybe retry logic here
                Log::warning("Message delivery failed", [
                    'agentId' => $agentId,
                    'conversationId' => $conversationId,
                    'status' => $status,
                    'traceId' => $validated['traceId'] ?? null
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Failure acknowledgment received'
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Error processing acknowledgment", [
                'error' => $e->getMessage(),
                'request_data' => $request->all(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal server error'
            ], 500);
        }
    }

    /**
     * Remove message from Redis queue for the agent
     */
    protected function removeMessageFromRedis(string $agentId, string $conversationId, array $validated): bool
    {
        try {
            $listKey = "agent:{$agentId}:messages";

            // Get all messages in the agent's queue
            $messages = Redis::lRange($listKey, 0, -1);

            if (empty($messages)) {
                Log::info("No messages found in agent queue", [
                    'agentId' => $agentId,
                    'listKey' => $listKey
                ]);
                return false;
            }

            $messageRemoved = false;
            $messagesToKeep = [];

            foreach ($messages as $messageJson) {
                $messageData = json_decode($messageJson, true);

                if (!$messageData) {
                    continue;
                }

                // Check if this is the message to remove
                $shouldRemove = $this->shouldRemoveMessage($messageData, $conversationId, $validated);

                if ($shouldRemove) {
                    $messageRemoved = true;
                    Log::info("Message marked for removal", [
                        'agentId' => $agentId,
                        'conversationId' => $conversationId,
                        'messageConversationId' => $messageData['conversationId'] ?? 'N/A',
                        'messageId' => $validated['messageId'] ?? 'N/A'
                    ]);
                } else {
                    $messagesToKeep[] = $messageJson;
                }
            }

            if ($messageRemoved) {
                // Clear the list and re-populate with remaining messages
                Redis::del($listKey);

                if (!empty($messagesToKeep)) {
                    foreach ($messagesToKeep as $message) {
                        Redis::rPush($listKey, $message);
                    }
                }

                Log::info("Redis queue updated", [
                    'agentId' => $agentId,
                    'listKey' => $listKey,
                    'originalCount' => count($messages),
                    'remainingCount' => count($messagesToKeep)
                ]);

                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error("Error removing message from Redis", [
                'agentId' => $agentId,
                'conversationId' => $conversationId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    /**
     * Determine if a message should be removed based on acknowledgment data
     */
    protected function shouldRemoveMessage(array $messageData, string $conversationId, array $validated): bool
    {
        // Primary match: conversation ID
        if (($messageData['conversationId'] ?? '') !== $conversationId) {
            return false;
        }

        // If messageId is provided, use it for exact matching
        if (!empty($validated['messageId'])) {
            return ($messageData['messageId'] ?? $messageData['traceId'] ?? '') === $validated['messageId'];
        }

        // If timestamp is provided, use it for matching (assuming it's unique enough)
        if (!empty($validated['timestamp'])) {
            return ($messageData['timestamp'] ?? '') === $validated['timestamp'];
        }

        // If traceId is provided, use it for matching
        if (!empty($validated['traceId'])) {
            return ($messageData['traceId'] ?? '') === $validated['traceId'];
        }

        // Fallback: remove the most recent message for this conversation
        // This is risky but covers cases where only conversationId is provided
        return true;
    }

    /**
     * Get queue status for debugging
     */
    public function getQueueStatus(Request $request): JsonResponse
    {
        try {
            $agentId = $request->get('agentId');

            if (!$agentId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Agent ID is required'
                ], 400);
            }

            $listKey = "agent:{$agentId}:messages";
            $messageCount = Redis::lLen($listKey);
            $messages = Redis::lRange($listKey, 0, 9); // Get first 10 messages

            $messageData = [];
            foreach ($messages as $messageJson) {
                $data = json_decode($messageJson, true);
                if ($data) {
                    $messageData[] = [
                        'conversationId' => $data['conversationId'] ?? 'N/A',
                        'source' => $data['source'] ?? 'N/A',
                        'timestamp' => $data['timestamp'] ?? 'N/A',
                        'traceId' => $data['traceId'] ?? 'N/A'
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'agentId' => $agentId,
                'queueLength' => $messageCount,
                'messages' => $messageData
            ]);
        } catch (\Exception $e) {
            Log::error("Error getting queue status", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal server error'
            ], 500);
        }
    }
}
