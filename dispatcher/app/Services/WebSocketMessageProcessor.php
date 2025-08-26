<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class WebSocketMessageProcessor
{
    public function processMessages(): void
    {
        while (true) {
            try {
                // Process high priority messages first
                $message = Redis::rpop('websocket:messages:high');

                if (!$message) {
                    // If no high priority messages, process normal ones
                    $message = Redis::rpop('websocket:messages:normal');
                }

                if ($message) {
                    $decodedMessage = json_decode($message, true);
                    $this->sendToWebSocket($decodedMessage);
                } else {
                    // No messages, sleep briefly
                    usleep(100000); // 100ms
                }
            } catch (\Exception $e) {
                Log::error("Error processing WebSocket messages", [
                    'error' => $e->getMessage()
                ]);
                sleep(1);
            }
        }
    }

    protected function sendToWebSocket(array $message): void
    {
        // TODO: Implement  WebSocket sending logic here

        Log::info("Sending message via WebSocket", [
            'message_id' => $message['id'],
            'platform' => $message['platform'],
            'type' => $message['type']
        ]);
    }
}
