<?php

namespace App\Console\Commands\Testing;

use App\Enums\MessagePriority;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class DebugTestCase2 extends Command
{
    protected $signature = 'debug:test-case-2';
    protected $description = 'Debug test case 2 capacity issue';

    public function handle()
    {
        $this->info('🔍 Debugging Test Case 2: Insufficient Capacity');

        // Clear system like the test does
        $this->clearSystem();

        $this->info("✅ System cleared");

        // Check what agents exist after clearing
        $agentKeys = Redis::keys('agent:*');
        $this->info("🔍 Agent keys after clearing: " . count($agentKeys));
        foreach ($agentKeys as $key) {
            $this->info("   - {$key}");
        }

        // Create the exact same agent as the test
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
        $this->info("✅ Created low capacity agent");

        // Check all agents again
        $agentKeys = Redis::keys('agent:*');
        $this->info("🔍 Agent keys after creating test agent: " . count($agentKeys));

        foreach ($agentKeys as $key) {
            $cleanKey = str_replace(config('database.redis.options.prefix', ''), '', $key);
            $agentData = Redis::hGetAll($cleanKey);

            if (!empty($agentData)) {
                $skills = json_decode($agentData['SKILL'] ?? '[]', true);
                $this->info("   - {$agentData['AGENT_ID']}: Status={$agentData['STATUS']}, Scope={$agentData['AVAILABLE_SCOPE']}, Skills=" . implode(',', $skills));

                // Check if this agent can handle email with weight 2
                $canHandle = (
                    $agentData['STATUS'] === 'AVAILABLE' &&
                    in_array('email', $skills) &&
                    (int)$agentData['AVAILABLE_SCOPE'] >= 2
                );

                if ($canHandle) {
                    $this->error("   ❌ This agent CAN handle email weight 2!");
                } else {
                    $this->info("   ✅ This agent cannot handle email weight 2");
                }
            }
        }

        // Add the test message
        $message = [
            'conversationId' => 'email_high_weight',
            'source' => 'email',
            'content' => 'Email message requiring 2 capacity',
            'queued_at' => now()->toISOString(),
            'userId' => 'user_1'
        ];
        Redis::rPush('pending_messages_low', json_encode($message));
        $this->info("✅ Added email message to low priority queue");

        // Now simulate the processing
        $this->info("🚀 Processing pending messages...");
        $this->call('kafka:process-pending');

        // Check result
        $queueLength = Redis::lLen('pending_messages_low');
        if ($queueLength > 0) {
            $this->info("✅ CORRECT: Message remained in queue (insufficient capacity)");
        } else {
            $this->error("❌ WRONG: Message was processed when it shouldn't have been");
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
