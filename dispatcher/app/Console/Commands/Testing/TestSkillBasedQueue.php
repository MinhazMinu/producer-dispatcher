<?php

namespace App\Console\Commands\Testing;

use App\Enums\HandlerType;
use App\Enums\MessagePriority;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class TestSkillBasedQueue extends Command
{
    protected $signature = 'test:skill-based-queue';
    protected $description = 'Test skill-based queue processing to demonstrate the improvement';

    public function handle()
    {
        $this->info('🧪 Testing Skill-Based Queue Processing');
        $this->info('=====================================');

        // Clear existing queues
        $this->clearQueues();

        // Create a scenario like the user described
        $this->createTestScenario();

        // Show initial queue state
        $this->showQueueState();

        // Create agents with specific skills
        $this->createTestAgents();

        // Process the queue
        $this->info("\n🚀 Processing queue with skill-based matching...");
        $this->call('kafka:process-pending');

        // Show final state
        $this->showQueueState();
        $this->showAgentAssignments();
    }

    private function clearQueues(): void
    {
        $priorities = ['high', 'medium', 'low'];
        foreach ($priorities as $priority) {
            Redis::del("pending_messages_{$priority}");
        }

        // Clear agent data
        $agentKeys = Redis::keys('agent:*');
        foreach ($agentKeys as $key) {
            Redis::del($key);
        }

        // Clear conversation mappings
        $conversationKeys = Redis::keys('conversation:*');
        foreach ($conversationKeys as $key) {
            Redis::del($key);
        }

        $this->info('✅ Cleared all queues and agent data');
    }

    private function createTestScenario(): void
    {
        $this->info("\n📋 Creating test scenario:");
        $this->info("   - 19 Facebook Messenger messages (high priority)");
        $this->info("   - 1 WhatsApp message (high priority, position 20)");

        $queueKey = 'pending_messages_high';

        // Add 19 Facebook Messenger messages
        for ($i = 1; $i <= 19; $i++) {
            $message = [
                'conversationId' => "fb_conv_{$i}",
                'source' => 'facebook_messenger',
                'content' => "Facebook message {$i}",
                'queued_at' => now()->subMinutes(20 - $i)->toISOString(),
                'userId' => "fb_user_{$i}"
            ];

            Redis::rPush($queueKey, json_encode($message));
        }

        // Add 1 WhatsApp message at position 20
        $whatsappMessage = [
            'conversationId' => 'whatsapp_conv_1',
            'source' => 'whatsapp',
            'content' => 'WhatsApp message (position 20)',
            'queued_at' => now()->subMinutes(1)->toISOString(),
            'userId' => 'whatsapp_user_1'
        ];

        Redis::rPush($queueKey, json_encode($whatsappMessage));

        $this->info("✅ Created test scenario with 20 messages");
    }

    private function createTestAgents(): void
    {
        $this->info("\n👥 Creating test agents:");

        // Agent 1: Only handles WhatsApp
        $agent1 = [
            'AGENT_ID' => 'agent_whatsapp_only',
            'AGENT_NAME' => 'WhatsApp Specialist',
            'AGENT_TYPE' => 'NORMAL',
            'STATUS' => 'AVAILABLE',
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 5,
            'CONTACT_TYPE' => json_encode([]),
            'SKILL' => json_encode(['whatsapp']),
            'BUSYSINCE' => null
        ];

        // Agent 2: Only handles Facebook Messenger
        $agent2 = [
            'AGENT_ID' => 'agent_facebook_only',
            'AGENT_NAME' => 'Facebook Specialist',
            'AGENT_TYPE' => 'NORMAL',
            'STATUS' => 'AVAILABLE',
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 5,
            'CONTACT_TYPE' => json_encode([]),
            'SKILL' => json_encode(['facebook_messenger']),
            'BUSYSINCE' => null
        ];

        // Store agents in Redis
        Redis::hMSet('agent:agent_whatsapp_only', $agent1);
        Redis::hMSet('agent:agent_facebook_only', $agent2);

        $this->info("✅ Agent 1: WhatsApp specialist (available)");
        $this->info("✅ Agent 2: Facebook specialist (available)");
        $this->info("");
        $this->info("💡 Expected behavior with skill-based processing:");
        $this->info("   - WhatsApp agent should get the WhatsApp message immediately");
        $this->info("   - Facebook agent should get Facebook messages");
        $this->info("   - No unnecessary waiting!");
    }

    private function showQueueState(): void
    {
        $this->info("\n📊 Current Queue State:");

        $highQueue = 'pending_messages_high';
        $queueLength = Redis::lLen($highQueue);

        $this->info("High Priority Queue: {$queueLength} messages");

        if ($queueLength > 0) {
            $this->info("Queue contents:");
            for ($i = 0; $i < min($queueLength, 5); $i++) {
                $messageJson = Redis::lIndex($highQueue, $i);
                if ($messageJson) {
                    $message = json_decode($messageJson, true);
                    $position = $i + 1;
                    $this->info("  {$position}. {$message['conversationId']} ({$message['source']})");
                }
            }

            if ($queueLength > 5) {
                $this->info("  ... and " . ($queueLength - 5) . " more messages");
            }
        }
    }

    private function showAgentAssignments(): void
    {
        $this->info("\n👥 Agent Assignments:");

        $agents = ['agent_whatsapp_only', 'agent_facebook_only'];

        foreach ($agents as $agentId) {
            $agent = Redis::hGetAll("agent:{$agentId}");
            if ($agent) {
                $scope = $agent['AVAILABLE_SCOPE'] ?? 0;
                $this->info("  {$agentId}: {$scope} available scope");

                // Show assigned conversations
                $conversations = Redis::keys("conversation:*");
                $agentConversations = [];

                foreach ($conversations as $key) {
                    if (Redis::get($key) === $agentId) {
                        $conversationId = str_replace('conversation:', '', $key);
                        $agentConversations[] = $conversationId;
                    }
                }

                if (!empty($agentConversations)) {
                    $this->info("    Conversations: " . implode(', ', $agentConversations));
                }
            }
        }
    }
}
