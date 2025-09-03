<?php

namespace App\Console\Commands\Testing;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class TestQueueFairness extends Command
{
    protected $signature = 'test:queue-fairness';
    protected $description = 'Test queue fairness - agents should get messages they can handle immediately';

    public function handle()
    {
        $this->info('🧪 Testing Queue Fairness - Skill-Based Processing');
        $this->info('=================================================');

        $this->testOriginalProblemScenario();
        $this->testMultipleSkillTypes();
        $this->testCapacityLimits();

        $this->info("\n🎉 Queue fairness tests completed!");
    }

    private function testOriginalProblemScenario(): void
    {
        $this->info("\n🔍 ORIGINAL PROBLEM: WhatsApp Agent Waiting for Facebook Messages");
        $this->info("================================================================");

        $this->clearSystem();

        // Create specialized agents
        $agents = [
            [
                'AGENT_ID' => 'facebook_specialist',
                'SKILL' => json_encode(['facebook_messenger']),
                'capacity' => 10
            ],
            [
                'AGENT_ID' => 'whatsapp_specialist',
                'SKILL' => json_encode(['whatsapp']),
                'capacity' => 5
            ]
        ];

        foreach ($agents as $agent) {
            $agentData = [
                'AGENT_ID' => $agent['AGENT_ID'],
                'AGENT_TYPE' => 'NORMAL',
                'STATUS' => 'AVAILABLE',
                'MAX_SCOPE' => $agent['capacity'],
                'AVAILABLE_SCOPE' => $agent['capacity'],
                'CONTACT_TYPE' => json_encode([]),
                'SKILL' => $agent['SKILL'],
                'BUSYSINCE' => now()->subHour()->format('Y-m-d H:i:s')
            ];
            Redis::hMSet("agent:{$agent['AGENT_ID']}", $agentData);
        }

        // Create the exact scenario: 19 Facebook + 1 WhatsApp at position 20
        $this->info("📝 Creating scenario: 19 Facebook Messenger + 1 WhatsApp (position 20)");

        for ($i = 1; $i <= 19; $i++) {
            $message = [
                'conversationId' => "facebook_msg_{$i}",
                'source' => 'facebook_messenger',
                'content' => "Facebook message {$i}",
                'queued_at' => now()->subMinutes(20 - $i)->toISOString(),
                'userId' => "fb_user_{$i}"
            ];
            Redis::rPush('pending_messages_high', json_encode($message));
        }

        // WhatsApp message at position 20
        $whatsappMessage = [
            'conversationId' => 'whatsapp_at_position_20',
            'source' => 'whatsapp',
            'content' => 'WhatsApp message at position 20',
            'queued_at' => now()->subMinute()->toISOString(),
            'userId' => 'whatsapp_user'
        ];
        Redis::rPush('pending_messages_high', json_encode($whatsappMessage));

        $this->info("✅ Queue created: 20 total messages (19 Facebook + 1 WhatsApp)");

        // Show initial queue state
        $queueLength = Redis::lLen('pending_messages_high');
        $this->info("📊 Initial queue length: {$queueLength}");

        // Process with skill-based algorithm
        $this->info("\n🚀 Processing with skill-based matching...");
        $startTime = microtime(true);
        $this->call('kafka:process-pending');
        $endTime = microtime(true);

        // Check results
        $whatsappAgent = Redis::get('conversation:whatsapp_at_position_20');
        $facebookAgent = Redis::get('conversation:facebook_msg_1');
        $remaining = Redis::lLen('pending_messages_high');

        $this->info("\n📈 Results:");
        $this->info("   Processing time: " . number_format(($endTime - $startTime) * 1000, 2) . "ms");
        $this->info("   Messages remaining: {$remaining}");
        $this->info("   WhatsApp message assigned to: " . ($whatsappAgent ?: 'NONE'));
        $this->info("   Facebook message assigned to: " . ($facebookAgent ?: 'NONE'));

        if ($whatsappAgent === 'whatsapp_specialist' && $facebookAgent === 'facebook_specialist') {
            $this->info("✅ SUCCESS: Skill-based processing works!");
            $this->info("   ✓ WhatsApp message jumped queue and got proper specialist");
            $this->info("   ✓ Facebook messages got Facebook specialist");
            $this->info("   ✓ No unnecessary waiting!");
        } else {
            $this->error("❌ FAIL: Messages not assigned to correct specialists");
        }
    }

    private function testMultipleSkillTypes(): void
    {
        $this->info("\n🔍 TEST: Multiple Skill Types in Same Priority Queue");
        $this->info("===================================================");

        $this->clearSystem();

        // Create agents with different skills
        $agents = [
            ['id' => 'email_agent', 'skills' => ['email']],
            ['id' => 'whatsapp_agent', 'skills' => ['whatsapp']],
            ['id' => 'facebook_agent', 'skills' => ['facebook_messenger']],
            ['id' => 'multi_skill_agent', 'skills' => ['instagram', 'website']]
        ];

        foreach ($agents as $agent) {
            $agentData = [
                'AGENT_ID' => $agent['id'],
                'AGENT_TYPE' => 'NORMAL',
                'STATUS' => 'AVAILABLE',
                'MAX_SCOPE' => 5,
                'AVAILABLE_SCOPE' => 5,
                'CONTACT_TYPE' => json_encode([]),
                'SKILL' => json_encode($agent['skills']),
                'BUSYSINCE' => now()->subHour()->format('Y-m-d H:i:s')
            ];
            Redis::hMSet("agent:{$agent['id']}", $agentData);
        }

        // Create mixed messages in single queue (all high priority)
        $messages = [
            ['source' => 'facebook_messenger', 'id' => 'fb_1'],
            ['source' => 'email', 'id' => 'email_1'],
            ['source' => 'whatsapp', 'id' => 'wa_1'],
            ['source' => 'instagram', 'id' => 'ig_1'],
            ['source' => 'website', 'id' => 'web_1'],
            ['source' => 'facebook_messenger', 'id' => 'fb_2'],
            ['source' => 'whatsapp', 'id' => 'wa_2']
        ];

        foreach ($messages as $msg) {
            $messageData = [
                'conversationId' => $msg['id'],
                'source' => $msg['source'],
                'content' => "Message from {$msg['source']}",
                'queued_at' => now()->toISOString(),
                'userId' => "user_{$msg['id']}"
            ];
            Redis::rPush('pending_messages_high', json_encode($messageData));
        }

        $this->info("✅ Created: 4 specialized agents, 7 mixed messages");

        // Process queue
        $this->call('kafka:process-pending');

        // Check if each message got the right specialist
        $assignments = [
            'fb_1' => ['expected' => 'facebook_agent', 'actual' => Redis::get('conversation:fb_1')],
            'email_1' => ['expected' => 'email_agent', 'actual' => Redis::get('conversation:email_1')],
            'wa_1' => ['expected' => 'whatsapp_agent', 'actual' => Redis::get('conversation:wa_1')],
            'ig_1' => ['expected' => 'multi_skill_agent', 'actual' => Redis::get('conversation:ig_1')],
            'web_1' => ['expected' => 'multi_skill_agent', 'actual' => Redis::get('conversation:web_1')]
        ];

        $correctAssignments = 0;
        foreach ($assignments as $messageId => $assignment) {
            if ($assignment['actual'] === $assignment['expected']) {
                $correctAssignments++;
                $this->info("   ✓ {$messageId} → {$assignment['actual']} (correct)");
            } else {
                $this->error("   ❌ {$messageId} → {$assignment['actual']} (expected: {$assignment['expected']})");
            }
        }

        if ($correctAssignments === count($assignments)) {
            $this->info("✅ SUCCESS: All messages assigned to correct specialists!");
        } else {
            $this->error("❌ FAIL: Some messages incorrectly assigned");
        }
    }

    private function testCapacityLimits(): void
    {
        $this->info("\n🔍 TEST: Queue Processing with Capacity Limits");
        $this->info("==============================================");

        $this->clearSystem();

        // Create agent with limited capacity
        $agent = [
            'AGENT_ID' => 'limited_capacity_agent',
            'AGENT_TYPE' => 'NORMAL',
            'STATUS' => 'AVAILABLE',
            'MAX_SCOPE' => 3,
            'AVAILABLE_SCOPE' => 3,
            'CONTACT_TYPE' => json_encode([]),
            'SKILL' => json_encode(['whatsapp']),
            'BUSYSINCE' => now()->subHour()->format('Y-m-d H:i:s')
        ];
        Redis::hMSet('agent:limited_capacity_agent', $agent);

        // Create 5 WhatsApp messages (weight=1 each, agent can handle 3)
        for ($i = 1; $i <= 5; $i++) {
            $message = [
                'conversationId' => "capacity_test_{$i}",
                'source' => 'whatsapp',
                'content' => "WhatsApp message {$i}",
                'queued_at' => now()->toISOString(),
                'userId' => "user_{$i}"
            ];
            Redis::rPush('pending_messages_high', json_encode($message));
        }

        $this->info("✅ Created: Agent with capacity 3, 5 WhatsApp messages");

        // Process queue
        $this->call('kafka:process-pending');

        // Check results
        $agentData = Redis::hGetAll('agent:limited_capacity_agent');
        $assignedCount = 0;

        for ($i = 1; $i <= 5; $i++) {
            $assignedAgent = Redis::get("conversation:capacity_test_{$i}");
            if ($assignedAgent === 'limited_capacity_agent') {
                $assignedCount++;
            }
        }

        $remaining = Redis::lLen('pending_messages_high');

        $this->info("📊 Results:");
        $this->info("   Messages assigned: {$assignedCount}");
        $this->info("   Messages remaining: {$remaining}");
        $this->info("   Agent available scope: {$agentData['AVAILABLE_SCOPE']}");
        $this->info("   Agent status: {$agentData['STATUS']}");

        if ($assignedCount === 3 && $remaining === 2 && $agentData['STATUS'] === 'OCCUPIED') {
            $this->info("✅ SUCCESS: Capacity limits respected correctly!");
        } else {
            $this->error("❌ FAIL: Capacity limits not handled properly");
        }
    }

    private function clearSystem(): void
    {
        // Clear all queues
        $queues = ['pending_messages_high', 'pending_messages_medium', 'pending_messages_low'];
        foreach ($queues as $queue) {
            Redis::del($queue);
        }

        // Clear agents
        $agentKeys = Redis::keys('agent:*');
        foreach ($agentKeys as $key) {
            Redis::del($key);
        }

        // Clear conversations
        $conversationKeys = Redis::keys('conversation:*');
        foreach ($conversationKeys as $key) {
            Redis::del($key);
        }
    }
}
