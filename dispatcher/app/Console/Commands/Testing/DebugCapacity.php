<?php

namespace App\Console\Commands\Testing;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class DebugCapacity extends Command
{
    protected $signature = 'debug:capacity';
    protected $description = 'Debug capacity checking logic';

    public function handle()
    {
        $this->info('🔍 Debugging Capacity Check Logic');

        // Clear and create test agent
        Redis::del('agent:test_capacity');

        $agent = [
            'AGENT_ID' => 'test_capacity',
            'AGENT_TYPE' => 'NORMAL',
            'STATUS' => 'AVAILABLE',
            'MAX_SCOPE' => '5',
            'AVAILABLE_SCOPE' => '1',  // Only 1 capacity
            'CONTACT_TYPE' => json_encode([]),
            'SKILL' => json_encode(['email']),
            'BUSYSINCE' => ''
        ];

        Redis::hMSet('agent:test_capacity', $agent);
        $this->info('✅ Created test agent with capacity 1');

        // Retrieve and check
        $retrieved = Redis::hGetAll('agent:test_capacity');
        $this->info('📊 Agent data: ' . json_encode($retrieved));

        $availableScope = (int)$retrieved['AVAILABLE_SCOPE'];
        $messageWeight = 2;

        $this->info("📈 Available scope: {$availableScope}");
        $this->info("📈 Message weight: {$messageWeight}");
        $this->info("🔍 Capacity check: {$availableScope} >= {$messageWeight} = " . ($availableScope >= $messageWeight ? 'PASS (SHOULD FAIL!)' : 'FAIL (CORRECT)'));

        // Test the actual filtering logic
        $agents = [$retrieved];
        $agents[0]['CONTACT_TYPE'] = json_decode($agents[0]['CONTACT_TYPE'], true);
        $agents[0]['SKILL'] = json_decode($agents[0]['SKILL'], true);

        $feasibleAgents = [];
        foreach ($agents as $agent) {
            $this->info("\n🧪 Testing agent: {$agent['AGENT_ID']}");

            // Check status
            $statusOk = $agent['STATUS'] === 'AVAILABLE';
            $this->info("   Status check: {$agent['STATUS']} === 'AVAILABLE' = " . ($statusOk ? 'PASS' : 'FAIL'));

            // Check skill
            $hasSkill = in_array('email', $agent['SKILL']);
            $this->info("   Skill check: in_array('email', " . json_encode($agent['SKILL']) . ") = " . ($hasSkill ? 'PASS' : 'FAIL'));

            // Check capacity
            $capacityOk = (int)$agent['AVAILABLE_SCOPE'] >= $messageWeight;
            $this->info("   Capacity check: {$agent['AVAILABLE_SCOPE']} >= {$messageWeight} = " . ($capacityOk ? 'PASS (WRONG!)' : 'FAIL (CORRECT)'));

            if ($statusOk && $hasSkill && $capacityOk) {
                $feasibleAgents[] = $agent;
                $this->error("   ❌ AGENT SHOULD NOT BE FEASIBLE!");
            } else {
                $this->info("   ✅ Agent correctly rejected");
            }
        }

        $this->info("\n📊 Result: " . count($feasibleAgents) . " feasible agents found");

        // Clean up
        Redis::del('agent:test_capacity');
    }
}
