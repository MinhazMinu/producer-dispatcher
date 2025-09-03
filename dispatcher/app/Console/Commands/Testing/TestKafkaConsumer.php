<?php

namespace App\Console\Commands\Testing;

use App\Services\KafkaConsumerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class TestKafkaConsumer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kafka:test-consumer';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Kafka consumer with sample message';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing Kafka Consumer Agent Assignment Logic');
        $this->info('===========================================');

        // Sample test message
        $testMessage = [
            "source" => "whatsapp",
            "conversationId" => "test_conv_001",
            "conversationType" => "new",
            "sender" => "8801847270265",
            "timestamp" => time(),
            "traceId" => "test-trace-" . uniqid()
        ];

        $this->info('Test message:');
        $this->line(json_encode($testMessage, JSON_PRETTY_PRINT));

        // Create consumer service
        $consumer = new KafkaConsumerService('test-topic');

        $this->info('Processing message using direct method calls...');

        try {
            // Use reflection to test the individual methods
            $reflection = new \ReflectionClass($consumer);

            // Test validateRequiredFields
            $validateMethod = $reflection->getMethod('validateRequiredFields');
            $validateMethod->setAccessible(true);
            $isValid = $validateMethod->invoke($consumer, $testMessage, 'test-topic');

            $this->info("Message validation: " . ($isValid ? "PASSED" : "FAILED"));

            if (!$isValid) {
                $this->error('Message validation failed');
                return 1;
            }

            // Test handleConversationTypeLogic
            $conversationMethod = $reflection->getMethod('handleConversationTypeLogic');
            $conversationMethod->setAccessible(true);
            $agentId = $conversationMethod->invoke($consumer, $testMessage);

            $this->info("Conversation type logic result: agentId = " . ($agentId ?? 'null'));

            // Test processValidatedMessage
            $processMethod = $reflection->getMethod('processValidatedMessage');
            $processMethod->setAccessible(true);
            $processMethod->invoke($consumer, $testMessage, $agentId);

            $this->info('Message processed successfully!');

            // Check if conversation was assigned
            $assignedAgent = \Illuminate\Support\Facades\Redis::get("conversation:{$testMessage['conversationId']}");
            if ($assignedAgent) {
                $this->info("Conversation assigned to agent: {$assignedAgent}");

                // Check agent's message queue
                $messageCount = \Illuminate\Support\Facades\Redis::lLen("agent:{$assignedAgent}:messages");
                $this->info("Agent {$assignedAgent} has {$messageCount} messages in queue");

                // Show latest message
                $latestMessage = \Illuminate\Support\Facades\Redis::lIndex("agent:{$assignedAgent}:messages", -1);
                if ($latestMessage) {
                    $this->info('Latest message in agent queue:');
                    $this->line(json_encode(json_decode($latestMessage, true), JSON_PRETTY_PRINT));
                }

                // Show updated agent data
                $agentData = \Illuminate\Support\Facades\Redis::hGetAll("agent:{$assignedAgent}");
                $this->info('Updated agent data:');
                $this->line(json_encode($agentData, JSON_PRETTY_PRINT));
            } else {
                $this->warn('No agent was assigned - message might be in pending queue');
                $pendingCount = \Illuminate\Support\Facades\Redis::lLen('pending_messages');
                $this->info("Pending messages: {$pendingCount}");

                if ($pendingCount > 0) {
                    $latestPending = \Illuminate\Support\Facades\Redis::lIndex('pending_messages', -1);
                    $this->info('Latest pending message:');
                    $this->line(json_encode(json_decode($latestPending, true), JSON_PRETTY_PRINT));
                }
            }
        } catch (\Exception $e) {
            $this->error('Error processing message: ' . $e->getMessage());
            $this->error('Trace: ' . $e->getTraceAsString());
        }

        return 0;
    }
}
