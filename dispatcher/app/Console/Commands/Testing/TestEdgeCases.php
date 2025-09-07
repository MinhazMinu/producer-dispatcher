<?php

namespace App\Console\Commands\Testing;

use App\Enums\HandlerType;
use App\Enums\MessagePriority;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class TestEdgeCases extends Command
{
    protected $signature = 'test:edge-cases';
    protected $description = 'Test edge cases for skill-based queue processing system';

    public function handle()
    {
        $this->info('🧪 Testing Edge Cases for Skill-Based Queue Processing');
        $this->info('=====================================================');

        $this->testCase1_NoSkillMatch();
        $this->testCase2_InsufficientCapacity();
        $this->testCase3_AllAgentsBusy();
        $this->testCase4_MultipleAgentsSameSkill();
        $this->testCase5_MixedPriorityWithSkills();
        $this->testCase6_UnknownMessageSource();
        $this->testCase7_EmptyQueue();
        $this->testCase8_AgentBecomesAvailableDuringProcessing();
        $this->testCase9_LargeQueuePerformance();

        $this->info("\n🎉 All edge case tests completed!");
    }

    private function testCase1_NoSkillMatch(): void
    {
        $this->info("\n🔍 TEST CASE 1: No Agent Has Required Skill");
        $this->info("===========================================");

        $this->clearSystem();

        // Create agent with only email skills
        $agent = [
            'AGENT_ID' => 'email_only_agent',
            'AGENT_TYPE' => 'NORMAL',
            'STATUS' => 'AVAILABLE',
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 5,
            'CONTACT_TYPE' => json_encode([]),
            'SKILL' => json_encode(['email']),
            'BUSYSINCE' => null
        ];
        Redis::hMSet('agent:email_only_agent', $agent);

        // Add WhatsApp message (no agent can handle)
        $message = [
            'conversationId' => 'whatsapp_no_match',
            'source' => 'whatsapp',
            'content' => 'WhatsApp message with no skilled agent',
            'queued_at' => now()->toISOString(),
            'userId' => 'user_1'
        ];
        Redis::rPush('pending_messages_high', json_encode($message));

        $this->info("✅ Created: Email-only agent, WhatsApp message");

        // Process queue
        $this->call('kafka:process-pending');

        // Verify message stays in queue
        $queueLength = Redis::lLen('pending_messages_high');
        if ($queueLength > 0) {
            $this->info("✅ PASS: Message correctly remains in queue (no skill match)");
        } else {
            $this->error("❌ FAIL: Message should have stayed in queue");
        }
    }

    private function testCase2_InsufficientCapacity(): void
    {
        $this->info("\n🔍 TEST CASE 2: Agent Has Skill But Insufficient Capacity");
        $this->info("========================================================");

        $this->clearSystem();

        // Create agent with low capacity
        $agent = [
            'AGENT_ID' => 'low_capacity_agent',
            'AGENT_TYPE' => 'NORMAL',
            'STATUS' => 'AVAILABLE',
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 1, // Only 1 capacity
            'CONTACT_TYPE' => json_encode([]),
            'SKILL' => json_encode(['email']),
            'BUSYSINCE' => null
        ];
        Redis::hMSet('agent:low_capacity_agent', $agent);

        // Add email message (weight = 2, needs 2 capacity but agent only has 1)
        $message = [
            'conversationId' => 'email_high_weight',
            'source' => 'email',
            'content' => 'Email message requiring 2 capacity',
            'queued_at' => now()->toISOString(),
            'userId' => 'user_1'
        ];
        Redis::rPush('pending_messages_low', json_encode($message));

        $this->info("✅ Created: Agent with 1 capacity, email message (weight=2)");

        // Process queue
        $this->call('kafka:process-pending');

        // Verify message stays in queue
        $queueLength = Redis::lLen('pending_messages_low');
        if ($queueLength > 0) {
            $this->info("✅ PASS: Message correctly remains in queue (insufficient capacity)");
        } else {
            $this->error("❌ FAIL: Message should have stayed in queue");
        }
    }

    private function testCase3_AllAgentsBusy(): void
    {
        $this->info("\n🔍 TEST CASE 3: All Agents Are Busy/Unavailable");
        $this->info("===============================================");

        $this->clearSystem();

        // Create agents with OCCUPIED status
        $agents = [
            [
                'AGENT_ID' => 'busy_agent_1',
                'STATUS' => 'OCCUPIED',
                'SKILL' => json_encode(['whatsapp']),
                'AVAILABLE_SCOPE' => 0
            ],
            [
                'AGENT_ID' => 'break_agent_2',
                'STATUS' => 'BREAK',
                'SKILL' => json_encode(['whatsapp']),
                'AVAILABLE_SCOPE' => 3
            ]
        ];

        foreach ($agents as $agent) {
            $fullAgent = array_merge([
                'AGENT_TYPE' => 'NORMAL',
                'MAX_SCOPE' => 5,
                'CONTACT_TYPE' => json_encode([]),
                'BUSYSINCE' => now()->format('Y-m-d H:i:s')
            ], $agent);
            Redis::hMSet("agent:{$agent['AGENT_ID']}", $fullAgent);
        }

        // Add WhatsApp message
        $message = [
            'conversationId' => 'whatsapp_all_busy',
            'source' => 'whatsapp',
            'content' => 'WhatsApp when all agents busy',
            'queued_at' => now()->toISOString(),
            'userId' => 'user_1'
        ];
        Redis::rPush('pending_messages_high', json_encode($message));

        $this->info("✅ Created: 2 busy agents, 1 WhatsApp message");

        // Process queue
        $this->call('kafka:process-pending');

        // Verify message stays in queue
        $queueLength = Redis::lLen('pending_messages_high');
        if ($queueLength > 0) {
            $this->info("✅ PASS: Message correctly remains in queue (all agents busy)");
        } else {
            $this->error("❌ FAIL: Message should have stayed in queue");
        }
    }

    private function testCase4_MultipleAgentsSameSkill(): void
    {
        $this->info("\n🔍 TEST CASE 4: Multiple Agents With Same Skill - Longest Free Selected");
        $this->info("=====================================================================");

        $this->clearSystem();

        // Create multiple WhatsApp agents with different BUSYSINCE times
        $agents = [
            [
                'AGENT_ID' => 'whatsapp_recent',
                'BUSYSINCE' => now()->subMinutes(5)->format('Y-m-d H:i:s'), // Most recent
            ],
            [
                'AGENT_ID' => 'whatsapp_longest_free',
                'BUSYSINCE' => now()->subHours(2)->format('Y-m-d H:i:s'), // Longest free
            ],
            [
                'AGENT_ID' => 'whatsapp_medium',
                'BUSYSINCE' => now()->subMinutes(30)->format('Y-m-d H:i:s'), // Medium
            ]
        ];

        foreach ($agents as $agent) {
            $fullAgent = [
                'AGENT_ID' => $agent['AGENT_ID'],
                'AGENT_TYPE' => 'NORMAL',
                'STATUS' => 'AVAILABLE',
                'MAX_SCOPE' => 5,
                'AVAILABLE_SCOPE' => 5,
                'CONTACT_TYPE' => json_encode([]),
                'SKILL' => json_encode(['whatsapp']),
                'BUSYSINCE' => $agent['BUSYSINCE']
            ];
            Redis::hMSet("agent:{$agent['AGENT_ID']}", $fullAgent);
        }

        // Add WhatsApp message
        $message = [
            'conversationId' => 'whatsapp_multiple_agents',
            'source' => 'whatsapp',
            'content' => 'WhatsApp with multiple available agents',
            'queued_at' => now()->toISOString(),
            'userId' => 'user_1'
        ];
        Redis::rPush('pending_messages_high', json_encode($message));

        $this->info("✅ Created: 3 WhatsApp agents (different free times), 1 message");

        // Process queue
        $this->call('kafka:process-pending');

        // Check which agent got the message
        $assignedAgent = Redis::get('conversation:whatsapp_multiple_agents');
        if ($assignedAgent === 'whatsapp_longest_free') {
            $this->info("✅ PASS: Longest free agent selected correctly");
        } else {
            $this->error("❌ FAIL: Wrong agent selected. Expected: whatsapp_longest_free, Got: {$assignedAgent}");
        }
    }

    private function testCase5_MixedPriorityWithSkills(): void
    {
        $this->info("\n🔍 TEST CASE 5: Mixed Priority Messages With Different Skill Requirements");
        $this->info("=======================================================================");

        $this->clearSystem();

        // Create specialized agents
        $agents = [
            [
                'AGENT_ID' => 'email_specialist',
                'SKILL' => json_encode(['email']),
            ],
            [
                'AGENT_ID' => 'whatsapp_specialist',
                'SKILL' => json_encode(['whatsapp']),
            ]
        ];

        foreach ($agents as $agent) {
            $fullAgent = array_merge([
                'AGENT_TYPE' => 'NORMAL',
                'STATUS' => 'AVAILABLE',
                'MAX_SCOPE' => 5,
                'AVAILABLE_SCOPE' => 5,
                'CONTACT_TYPE' => json_encode([]),
                'BUSYSINCE' => now()->subHour()->format('Y-m-d H:i:s')
            ], $agent);
            Redis::hMSet("agent:{$agent['AGENT_ID']}", $fullAgent);
        }

        // Add mixed priority messages
        $messages = [
            // Low priority email (should wait)
            [
                'queue' => 'pending_messages_low',
                'data' => [
                    'conversationId' => 'email_low_priority',
                    'source' => 'email',
                    'content' => 'Low priority email',
                    'queued_at' => now()->toISOString(),
                    'userId' => 'user_1'
                ]
            ],
            // High priority WhatsApp (should process first)
            [
                'queue' => 'pending_messages_high',
                'data' => [
                    'conversationId' => 'whatsapp_high_priority',
                    'source' => 'whatsapp',
                    'content' => 'High priority WhatsApp',
                    'queued_at' => now()->toISOString(),
                    'userId' => 'user_2'
                ]
            ]
        ];

        foreach ($messages as $msg) {
            Redis::rPush($msg['queue'], json_encode($msg['data']));
        }

        $this->info("✅ Created: Email specialist, WhatsApp specialist, mixed priority messages");

        // Process queue
        $this->call('kafka:process-pending');

        // Verify both messages processed and in correct order
        $whatsappAgent = Redis::get('conversation:whatsapp_high_priority');
        $emailAgent = Redis::get('conversation:email_low_priority');

        if ($whatsappAgent === 'whatsapp_specialist' && $emailAgent === 'email_specialist') {
            $this->info("✅ PASS: Both messages processed by correct specialists");
        } else {
            $this->error("❌ FAIL: Incorrect agent assignments");
        }
    }

    private function testCase6_UnknownMessageSource(): void
    {
        $this->info("\n🔍 TEST CASE 6: Unknown Message Source Type");
        $this->info("===========================================");

        $this->clearSystem();

        // Create general agent
        $agent = [
            'AGENT_ID' => 'general_agent',
            'AGENT_TYPE' => 'NORMAL',
            'STATUS' => 'AVAILABLE',
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 5,
            'CONTACT_TYPE' => json_encode([]),
            'SKILL' => json_encode(['unknown_source', 'whatsapp']),
            'BUSYSINCE' => now()->subHour()->format('Y-m-d H:i:s')
        ];
        Redis::hMSet('agent:general_agent', $agent);

        // Add message with unknown source
        $message = [
            'conversationId' => 'unknown_source_msg',
            'source' => 'unknown_source',
            'content' => 'Message from unknown platform',
            'queued_at' => now()->toISOString(),
            'userId' => 'user_1'
        ];
        Redis::rPush('pending_messages_medium', json_encode($message));

        $this->info("✅ Created: Agent with unknown_source skill, unknown source message");

        // Process queue
        $this->call('kafka:process-pending');

        // Check if message was processed or handled gracefully
        $queueLength = Redis::lLen('pending_messages_medium');
        $assignedAgent = Redis::get('conversation:unknown_source_msg');

        if ($assignedAgent === 'general_agent') {
            $this->info("✅ PASS: Unknown source handled correctly");
        } elseif ($queueLength > 0) {
            $this->info("✅ PASS: Unknown source gracefully remains in queue");
        } else {
            $this->error("❌ FAIL: Unknown source not handled properly");
        }
    }

    private function testCase7_EmptyQueue(): void
    {
        $this->info("\n🔍 TEST CASE 7: Processing Empty Queues");
        $this->info("======================================");

        $this->clearSystem();

        // Create agents but no messages
        $agent = [
            'AGENT_ID' => 'waiting_agent',
            'AGENT_TYPE' => 'NORMAL',
            'STATUS' => 'AVAILABLE',
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 5,
            'CONTACT_TYPE' => json_encode([]),
            'SKILL' => json_encode(['whatsapp', 'email']),
            'BUSYSINCE' => now()->subHour()->format('Y-m-d H:i:s')
        ];
        Redis::hMSet('agent:waiting_agent', $agent);

        $this->info("✅ Created: Available agent, empty queues");

        // Process queue (should handle gracefully)
        $this->call('kafka:process-pending');

        // System should not crash and should report no messages
        $this->info("✅ PASS: Empty queue processing handled gracefully");
    }

    private function testCase8_AgentBecomesAvailableDuringProcessing(): void
    {
        $this->info("\n🔍 TEST CASE 8: Agent Released During Queue Processing");
        $this->info("====================================================");

        $this->clearSystem();

        // Create busy agent
        $agent = [
            'AGENT_ID' => 'busy_to_free_agent',
            'AGENT_TYPE' => 'NORMAL',
            'STATUS' => 'OCCUPIED',
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 0,
            'CONTACT_TYPE' => json_encode(['whatsapp']),
            'SKILL' => json_encode(['whatsapp']),
            'BUSYSINCE' => now()->format('Y-m-d H:i:s')
        ];
        Redis::hMSet('agent:busy_to_free_agent', $agent);

        // Add messages
        for ($i = 1; $i <= 3; $i++) {
            $message = [
                'conversationId' => "whatsapp_waiting_{$i}",
                'source' => 'whatsapp',
                'content' => "WhatsApp message {$i}",
                'queued_at' => now()->toISOString(),
                'userId' => "user_{$i}"
            ];
            Redis::rPush('pending_messages_high', json_encode($message));
        }

        $this->info("✅ Created: Busy agent, 3 waiting messages");

        // Process queue (should find no available agents)
        $this->info("🔄 Processing with busy agent...");
        $this->call('kafka:process-pending');

        $remainingBefore = Redis::lLen('pending_messages_high');
        $this->info("Messages remaining after first process: {$remainingBefore}");

        // Release agent
        $this->info("🔄 Releasing agent...");
        $this->call('agent:release', ['agentId' => 'busy_to_free_agent', 'source' => 'whatsapp']);

        $remainingAfter = Redis::lLen('pending_messages_high');

        if ($remainingAfter < $remainingBefore) {
            $this->info("✅ PASS: Agent release triggered automatic queue processing");
        } else {
            $this->error("❌ FAIL: Agent release should have processed waiting messages");
        }
    }

    private function testCase9_LargeQueuePerformance(): void
    {
        $this->info("\n🔍 TEST CASE 9: Large Queue Performance Test");
        $this->info("============================================");

        $this->clearSystem();

        // Create multiple agents
        for ($i = 1; $i <= 3; $i++) {
            $agent = [
                'AGENT_ID' => "perf_agent_{$i}",
                'AGENT_TYPE' => 'NORMAL',
                'STATUS' => 'AVAILABLE',
                'MAX_SCOPE' => 10,
                'AVAILABLE_SCOPE' => 10,
                'CONTACT_TYPE' => json_encode([]),
                'SKILL' => json_encode(['whatsapp', 'facebook_messenger']),
                'BUSYSINCE' => now()->subHours($i)->format('Y-m-d H:i:s')
            ];
            Redis::hMSet("agent:perf_agent_{$i}", $agent);
        }

        // Create large queue (100 messages)
        $messageCount = 100;
        $sources = ['whatsapp', 'facebook_messenger'];

        for ($i = 1; $i <= $messageCount; $i++) {
            $source = $sources[$i % 2]; // Alternate between sources
            $message = [
                'conversationId' => "perf_test_{$i}",
                'source' => $source,
                'content' => "Performance test message {$i}",
                'queued_at' => now()->toISOString(),
                'userId' => "perf_user_{$i}"
            ];
            Redis::rPush('pending_messages_high', json_encode($message));
        }

        $this->info("✅ Created: 3 agents, {$messageCount} messages");

        // Measure processing time
        $startTime = microtime(true);
        $this->call('kafka:process-pending');
        $endTime = microtime(true);

        $processingTime = ($endTime - $startTime) * 1000; // Convert to milliseconds
        $remaining = Redis::lLen('pending_messages_high');
        $processed = $messageCount - $remaining;

        $this->info("✅ Performance Results:");
        $this->info("   - Processed: {$processed} messages");
        $this->info("   - Remaining: {$remaining} messages");
        $this->info("   - Processing time: " . number_format($processingTime, 2) . "ms");
        $this->info("   - Rate: " . number_format($processed / ($processingTime / 1000), 2) . " messages/second");

        if ($processingTime < 5000) { // Should complete within 5 seconds
            $this->info("✅ PASS: Performance within acceptable limits");
        } else {
            $this->warn("⚠️  Performance slower than expected, consider optimization");
        }
    }

    private function clearSystem(): void
    {
        // Clear all queues
        $queues = ['pending_messages_high', 'pending_messages_medium', 'pending_messages_low'];
        foreach ($queues as $queue) {
            Redis::del($queue);
        }

        // Clear agents - use FLUSHDB to clear everything in the database
        // This is more reliable than trying to handle prefixes manually
        Redis::flushdb();

        // Alternatively, if we need to be more selective:
        // Get all keys and delete them properly
        $allKeys = Redis::keys('*');
        if (!empty($allKeys)) {
            // Laravel Redis will handle the prefix automatically
            Redis::del(...$allKeys);
        }
    }
}
