<?php

namespace App\Console\Commands\Testing;

use App\Services\KafkaConsumerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class ComprehensiveAgentTest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:comprehensive-agents';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Comprehensive test of agent assignment system';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Comprehensive Agent Assignment System Test');
        $this->info('==============================================');

        // Clear any existing conversation mappings and pending messages
        $this->info('🧹 Cleaning up previous test data...');
        $this->cleanupTestData();

        // Test scenarios
        $scenarios = [
            [
                'name' => 'WhatsApp Message - Should find multiple feasible agents',
                'message' => [
                    "source" => "whatsapp",
                    "conversationId" => "whatsapp_conv_001",
                    "conversationType" => "new",
                    "sender" => "8801847270265",
                    "timestamp" => time(),
                    "traceId" => "whatsapp-test-" . uniqid()
                ]
            ],
            [
                'name' => 'Email Message - Higher weight (2)',
                'message' => [
                    "source" => "email",
                    "conversationId" => "email_conv_001",
                    "conversationType" => "new",
                    "sender" => "user@example.com",
                    "timestamp" => time(),
                    "traceId" => "email-test-" . uniqid()
                ]
            ],
            [
                'name' => 'Facebook Message',
                'message' => [
                    "source" => "facebook_page",
                    "conversationId" => "facebook_conv_001",
                    "conversationType" => "new",
                    "sender" => "facebook_user_123",
                    "timestamp" => time(),
                    "traceId" => "facebook-test-" . uniqid()
                ]
            ],
            [
                'name' => 'Instagram Message',
                'message' => [
                    "source" => "instagram",
                    "conversationId" => "instagram_conv_001",
                    "conversationType" => "new",
                    "sender" => "insta_user_456",
                    "timestamp" => time(),
                    "traceId" => "instagram-test-" . uniqid()
                ]
            ],
            [
                'name' => 'Website Message',
                'message' => [
                    "source" => "webchat",
                    "conversationId" => "website_conv_001",
                    "conversationType" => "new",
                    "sender" => "web_visitor_789",
                    "timestamp" => time(),
                    "traceId" => "website-test-" . uniqid()
                ]
            ]
        ];

        foreach ($scenarios as $index => $scenario) {
            $this->info("\n" . ($index + 1) . ". Testing: " . $scenario['name']);
            $this->line(str_repeat('-', 50));

            $this->processTestMessage($scenario['message']);

            // Show current system state
            $this->showSystemState();

            if ($index < count($scenarios) - 1) {
                $this->info("\nPress Enter to continue to next test...");
                $this->line('');
            }
        }

        // Test existing conversation
        $this->info("\n🔄 Testing existing conversation...");
        $existingMessage = [
            "source" => "whatsapp",
            "conversationId" => "whatsapp_conv_001", // Same as first test
            "conversationType" => "old",
            "sender" => "8801847270265",
            "timestamp" => time(),
            "traceId" => "existing-test-" . uniqid()
        ];

        $this->processTestMessage($existingMessage);

        $this->info("\n✅ Comprehensive test completed!");
        $this->showFinalSummary();

        // Redis::flushdb();

        return 0;
    }

    private function cleanupTestData()
    {
        // Clean conversation mappings
        $convKeys = Redis::keys('conversation:*');
        foreach ($convKeys as $key) {
            $cleanKey = str_replace(config('database.redis.options.prefix', ''), '', $key);
            Redis::del($cleanKey);
        }

        // Clean all priority queues
        $priorities = [\App\Enums\MessagePriority::High, \App\Enums\MessagePriority::Medium, \App\Enums\MessagePriority::Low];
        foreach ($priorities as $priority) {
            Redis::del($priority->queueKey());
        }

        // Clean old pending messages queue (for backward compatibility)
        Redis::del('pending_messages');

        // Clean agent message queues
        $messageKeys = Redis::keys('agent:*:messages');
        foreach ($messageKeys as $key) {
            $cleanKey = str_replace(config('database.redis.options.prefix', ''), '', $key);
            Redis::del($cleanKey);
        }

        $this->info('✅ Test data cleaned');
    }

    private function processTestMessage(array $message)
    {
        try {
            $consumer = new KafkaConsumerService('test-topic');

            // Use reflection to test the methods
            $reflection = new \ReflectionClass($consumer);

            // Validate message
            $validateMethod = $reflection->getMethod('validateRequiredFields');
            $validateMethod->setAccessible(true);
            $isValid = $validateMethod->invoke($consumer, $message, 'test-topic');

            if (!$isValid) {
                $this->error('❌ Message validation failed');
                return;
            }

            // Handle conversation logic
            $conversationMethod = $reflection->getMethod('handleConversationTypeLogic');
            $conversationMethod->setAccessible(true);
            $agentId = $conversationMethod->invoke($consumer, $message);

            // Process message
            $processMethod = $reflection->getMethod('processValidatedMessage');
            $processMethod->setAccessible(true);
            $processMethod->invoke($consumer, $message, $agentId);

            // Check result
            $assignedAgent = Redis::get("conversation:{$message['conversationId']}");
            if ($assignedAgent) {
                $this->info("✅ Assigned to Agent {$assignedAgent}");

                // Show agent details
                $agentData = Redis::hGetAll("agent:{$assignedAgent}");
                $this->line("   Agent Type: {$agentData['AGENT_TYPE']}");
                $this->line("   Status: {$agentData['STATUS']}");
                $this->line("   Available Scope: {$agentData['AVAILABLE_SCOPE']}/{$agentData['MAX_SCOPE']}");
                $this->line("   Contact Types: {$agentData['CONTACT_TYPE']}");

                $messageCount = Redis::lLen("agent:{$assignedAgent}:messages");
                $this->line("   Messages in Queue: {$messageCount}");
            } else {
                $this->warn("⚠️  No agent assigned - message queued");
                $pendingCount = Redis::lLen('pending_messages');
                $this->line("   Pending Messages: {$pendingCount}");
            }
        } catch (\Exception $e) {
            $this->error("❌ Error: " . $e->getMessage());
        }
    }

    private function showSystemState()
    {
        $this->line("\n📊 Current System State:");

        // Show available agents
        $availableAgents = 0;
        $occupiedAgents = 0;
        $offlineAgents = 0;
        $breakAgents = 0;

        for ($i = 1; $i <= 10; $i++) {
            $agentData = Redis::hGetAll("agent:{$i}");
            if (!empty($agentData)) {
                switch ($agentData['STATUS']) {
                    case 'AVAILABLE':
                        $availableAgents++;
                        break;
                    case 'OCCUPIED':
                        $occupiedAgents++;
                        break;
                    case 'OFFLINE':
                        $offlineAgents++;
                        break;
                    case 'BREAK':
                        $breakAgents++;
                        break;
                }
            }
        }

        $this->line("   Available: {$availableAgents} | Occupied: {$occupiedAgents} | Break: {$breakAgents} | Offline: {$offlineAgents}");

        // Show pending messages
        $pendingCount = Redis::lLen('pending_messages');
        $this->line("   Pending Messages: {$pendingCount}");
    }

    private function showFinalSummary()
    {
        $this->info("\n📋 Final Summary:");

        // Show all agent statuses
        $this->line("\nAgent Status Report:");
        for ($i = 1; $i <= 10; $i++) {
            $agentData = Redis::hGetAll("agent:{$i}");
            if (!empty($agentData)) {
                $messageCount = Redis::lLen("agent:{$i}:messages");
                $this->line("Agent {$i}: {$agentData['STATUS']} | Scope: {$agentData['AVAILABLE_SCOPE']}/{$agentData['MAX_SCOPE']} | Messages: {$messageCount}");
            }
        }

        // Show conversation mappings
        $this->line("\nConversation Mappings:");
        $convKeys = Redis::keys('conversation:*');
        foreach ($convKeys as $key) {
            $cleanKey = str_replace(config('database.redis.options.prefix', ''), '', $key);
            $agentId = Redis::get($cleanKey);
            $convId = str_replace('conversation:', '', $cleanKey);
            $this->line("{$convId} → Agent {$agentId}");
        }

        $pendingCount = Redis::lLen('pending_messages');
        if ($pendingCount > 0) {
            $this->line("\nPending Messages: {$pendingCount}");
        }
    }
}
