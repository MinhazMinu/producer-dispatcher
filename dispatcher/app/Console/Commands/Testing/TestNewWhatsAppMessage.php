<?php

namespace App\Console\Commands\Testing;

use App\Services\KafkaConsumerService;
use Illuminate\Console\Command;

class TestNewWhatsAppMessage extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'kafka:test-new-whatsapp';

    /**
     * The console command description.
     */
    protected $description = 'Test new WhatsApp message when agents are busy';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing New WhatsApp Message (All Agents Busy)');
        $this->info('===============================================');

        // Sample test message with different conversation ID
        $testMessage = [
            "source" => "whatsapp",
            "conversationId" => "test_conv_999_new",
            "conversationType" => "new",
            "sender" => "8801847270299",
            "timestamp" => time(),
            "traceId" => "test-trace-new-" . uniqid()
        ];

        $this->info('Test new WhatsApp message:');
        $this->line(json_encode($testMessage, JSON_PRETTY_PRINT));

        // Create consumer service
        $consumer = new KafkaConsumerService('test-topic');

        $this->info('Processing new WhatsApp message...');

        try {
            // Use reflection to test the processValidatedMessage method
            $reflection = new \ReflectionClass($consumer);
            $processMethod = $reflection->getMethod('processValidatedMessage');
            $processMethod->setAccessible(true);
            $processMethod->invoke($consumer, $testMessage, -1); // -1 for new conversation

            $this->info('New WhatsApp message processed!');

            // Check if conversation was assigned
            $assignedAgent = \Illuminate\Support\Facades\Redis::get("conversation:{$testMessage['conversationId']}");
            if ($assignedAgent) {
                $this->info("New conversation assigned to agent: {$assignedAgent}");
            } else {
                $this->warn('No agent was assigned - message should be in pending queue');
                $pendingCount = \Illuminate\Support\Facades\Redis::lLen('pending_messages');
                $this->info("Pending messages: {$pendingCount}");

                if ($pendingCount > 0) {
                    $latestPending = \Illuminate\Support\Facades\Redis::lIndex('pending_messages', -1);
                    $this->info('Latest pending message:');
                    $this->line(json_encode(json_decode($latestPending, true), JSON_PRETTY_PRINT));
                }
            }
        } catch (\Exception $e) {
            $this->error('Error processing new WhatsApp message: ' . $e->getMessage());
            $this->error('Trace: ' . $e->getTraceAsString());
        }

        return 0;
    }
}
