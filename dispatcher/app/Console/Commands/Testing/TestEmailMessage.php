<?php

namespace App\Console\Commands\Testing;

use App\Services\KafkaConsumerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class TestEmailMessage extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'kafka:test-email';

    /**
     * The console command description.
     */
    protected $description = 'Test Kafka consumer with email message (weight 2)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing Email Message Processing (Weight 2)');
        $this->info('==========================================');

        // Sample test email message
        $testMessage = [
            "source" => "email",
            "conversationId" => "test_email_conv_002",
            "conversationType" => "new",
            "sender" => "user@example.com",
            "timestamp" => time(),
            "traceId" => "test-email-trace-" . uniqid()
        ];

        $this->info('Test email message:');
        $this->line(json_encode($testMessage, JSON_PRETTY_PRINT));

        // Create consumer service
        $consumer = new KafkaConsumerService('test-topic');

        $this->info('Processing email message...');

        try {
            // Use reflection to test the individual methods
            $reflection = new \ReflectionClass($consumer);

            // Test processValidatedMessage
            $processMethod = $reflection->getMethod('processValidatedMessage');
            $processMethod->setAccessible(true);
            $processMethod->invoke($consumer, $testMessage, -1); // -1 for new conversation

            $this->info('Email message processed successfully!');

            // Check if conversation was assigned
            $assignedAgent = \Illuminate\Support\Facades\Redis::get("conversation:{$testMessage['conversationId']}");
            if ($assignedAgent) {
                $this->info("Email conversation assigned to agent: {$assignedAgent}");

                // Show updated agent data
                $agentData = \Illuminate\Support\Facades\Redis::hGetAll("agent:{$assignedAgent}");
                $this->info('Updated agent data after email assignment:');
                $this->line(json_encode($agentData, JSON_PRETTY_PRINT));
            } else {
                $this->warn('No agent was assigned - email message might be in pending queue');
                $pendingCount = \Illuminate\Support\Facades\Redis::lLen('pending_messages');
                $this->info("Pending messages: {$pendingCount}");
            }
        } catch (\Exception $e) {
            $this->error('Error processing email message: ' . $e->getMessage());
            $this->error('Trace: ' . $e->getTraceAsString());
        }

        return 0;
    }
}
