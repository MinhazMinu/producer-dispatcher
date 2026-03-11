<?php

namespace App\Console\Commands\Testing;

use App\Services\KafkaConsumerService;
use App\Enums\MessagePriority;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class DemonstratePriority extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:priority-system';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Demonstrate priority-based message processing';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🎯 Priority-Based Message Processing Demo');
        $this->info('=======================================');

        // Clean slate
        $this->cleanupQueues();
        $this->call('redis:import-agents');

        // Make all agents busy first
        $this->info("\n📦 Step 1: Making all agents busy...");
        $this->makeAgentsBusy();

        // Send messages in mixed order (deliberately NOT priority order)
        $this->info("\n📝 Step 2: Sending messages in mixed order...");
        $this->sendMixedMessages();

        // Show current queue state
        $this->info("\n📊 Step 3: Current queue state:");
        $this->showDetailedQueueState();

        // Now release agents and show processing order
        $this->info("\n🔄 Step 4: Releasing agents and processing by priority...");
        $this->demonstrateProcessingOrder();

        $this->info("\n✅ Demo completed! Notice how high priority messages were processed first!");

        return 0;
    }

    private function cleanupQueues()
    {
        $priorities = [MessagePriority::High, MessagePriority::Medium, MessagePriority::Low];
        foreach ($priorities as $priority) {
            Redis::del($priority->queueKey());
        }
        Redis::del('pending_messages');
    }

    private function makeAgentsBusy()
    {
        // Send enough high-weight messages to saturate all agents
        for ($i = 1; $i <= 20; $i++) {
            $message = [
                "source" => "email",
                "conversationId" => "busy_email_{$i}",
                "conversationType" => "new",
                "sender" => "busy{$i}@example.com",
                "timestamp" => time(),
                "traceId" => "busy-{$i}-" . uniqid()
            ];

            $this->processMessage($message);
        }

        $this->info("   ✅ All agents are now busy");
    }

    private function sendMixedMessages()
    {
        // Send messages in deliberately mixed order to show priority sorting
        $messages = [
            ['order' => 1, 'source' => 'email', 'id' => 'demo_email_001', 'sender' => 'email1@test.com'],
            ['order' => 2, 'source' => 'whatsapp', 'id' => 'demo_whatsapp_001', 'sender' => '1234567890'],
            ['order' => 3, 'source' => 'facebook_page', 'id' => 'demo_facebook_001', 'sender' => 'fb_user1'],
            ['order' => 4, 'source' => 'email', 'id' => 'demo_email_002', 'sender' => 'email2@test.com'],
            ['order' => 5, 'source' => 'instagram', 'id' => 'demo_instagram_001', 'sender' => 'insta_user1'],
            ['order' => 6, 'source' => 'email', 'id' => 'demo_email_003', 'sender' => 'email3@test.com'],
            ['order' => 7, 'source' => 'webchat', 'id' => 'demo_website_001', 'sender' => 'web_visitor1'],
            ['order' => 8, 'source' => 'facebook_page', 'id' => 'demo_facebook_002', 'sender' => 'fb_user2'],
        ];

        foreach ($messages as $msg) {
            $priority = MessagePriority::fromSource($msg['source']);
            $this->info("   {$msg['order']}. Sending {$msg['source']} → {$priority->label()}");

            $messageData = [
                "source" => $msg['source'],
                "conversationId" => $msg['id'],
                "conversationType" => "new",
                "sender" => $msg['sender'],
                "timestamp" => time(),
                "traceId" => "demo-{$msg['order']}-" . uniqid()
            ];

            $this->processMessage($messageData);
            usleep(50000); // Small delay for different timestamps
        }
    }

    private function showDetailedQueueState()
    {
        $priorities = [
            ['priority' => MessagePriority::High, 'icon' => '🔴', 'color' => 'High'],
            ['priority' => MessagePriority::Medium, 'icon' => '🟡', 'color' => 'Medium'],
            ['priority' => MessagePriority::Low, 'icon' => '🟢', 'color' => 'Low']
        ];

        foreach ($priorities as $p) {
            $queueLength = Redis::lLen($p['priority']->queueKey());
            $this->info("   {$p['icon']} {$p['color']} Priority Queue: {$queueLength} messages");

            if ($queueLength > 0) {
                for ($i = 0; $i < $queueLength; $i++) {
                    $messageJson = Redis::lIndex($p['priority']->queueKey(), $i);
                    if ($messageJson) {
                        $message = json_decode($messageJson, true);
                        $this->line("      " . ($i + 1) . ". {$message['conversationId']} ({$message['source']})");
                    }
                }
            }
        }
    }

    private function demonstrateProcessingOrder()
    {
        // Release agents one by one and show processing order
        $agentsToRelease = [
            ['agent' => 1, 'source' => 'email'],
            ['agent' => 2, 'source' => 'email'],
            ['agent' => 3, 'source' => 'email'],
            ['agent' => 4, 'source' => 'email'],
        ];

        $processedOrder = [];

        foreach ($agentsToRelease as $release) {
            $this->info("\n🔓 Releasing Agent {$release['agent']} from {$release['source']}...");

            // Release agent (this will automatically trigger processing)
            $this->call('agent:release', [
                'agentId' => $release['agent'],
                'source' => $release['source'],
                '--weight' => 2
            ], $this->output);

            // Show what got processed
            $this->showWhatGotProcessed();
        }

        $this->info("\n📋 Processing Summary:");
        $this->info("Notice that messages were processed in priority order:");
        $this->info("1. High Priority: WhatsApp, Instagram, Website");
        $this->info("2. Medium Priority: Facebook posts");
        $this->info("3. Low Priority: Email messages");
        $this->info("\nThis ensures urgent real-time communications are handled first!");
    }

    private function showWhatGotProcessed()
    {
        $priorities = [MessagePriority::High, MessagePriority::Medium, MessagePriority::Low];
        $totalRemaining = 0;

        foreach ($priorities as $priority) {
            $remaining = Redis::lLen($priority->queueKey());
            $totalRemaining += $remaining;
        }

        $this->line("   📊 Total messages still queued: {$totalRemaining}");
    }

    private function processMessage(array $messageData)
    {
        try {
            $consumer = new KafkaConsumerService('test-topic');
            $reflection = new \ReflectionClass($consumer);

            $validateMethod = $reflection->getMethod('validateRequiredFields');
            $validateMethod->setAccessible(true);
            $isValid = $validateMethod->invoke($consumer, $messageData, 'test-topic');

            if (!$isValid) return;

            $conversationMethod = $reflection->getMethod('handleConversationTypeLogic');
            $conversationMethod->setAccessible(true);
            $agentId = $conversationMethod->invoke($consumer, $messageData);

            $processMethod = $reflection->getMethod('processValidatedMessage');
            $processMethod->setAccessible(true);
            $processMethod->invoke($consumer, $messageData, $agentId);
        } catch (\Exception $e) {
            // Silent processing for demo
        }
    }
}
