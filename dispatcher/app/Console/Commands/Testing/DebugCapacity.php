<?php

namespace App\Console\Commands\Testing;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Carbon\Carbon;

class DebugCapacity extends Command
{
    protected $signature = 'debug:capacity {--scenario=all : Scenario to test (all, capacity, skills, status, mixed, load)}';
    protected $description = 'Enhanced capacity debugging with multiple agents and scenarios';

    protected array $testAgents = [];
    protected array $testResults = [];

    public function handle()
    {
        $scenario = $this->option('scenario');

        $this->info('🚀 Enhanced Agent Capacity Testing System');
        $this->info('=' . str_repeat('=', 50));

        $this->cleanupTestData();

        switch ($scenario) {
            case 'capacity':
                $this->testCapacityScenarios();
                break;
            case 'skills':
                $this->testSkillScenarios();
                break;
            case 'status':
                $this->testStatusScenarios();
                break;
            case 'mixed':
                $this->testMixedScenarios();
                break;
            case 'load':
                $this->testLoadScenarios();
                break;
            case 'all':
            default:
                $this->testAllScenarios();
                break;
        }

        $this->displaySummary();
        $this->cleanupTestData();
    }

    /**
     * Test all scenarios
     */
    protected function testAllScenarios(): void
    {
        $this->info("\n🎯 Running all test scenarios");

        $this->testCapacityScenarios();
        $this->testSkillScenarios();
        $this->testStatusScenarios();
        $this->testMixedScenarios();
        $this->testLoadScenarios();
    }

    /**
     * Test capacity-related scenarios
     */
    protected function testCapacityScenarios(): void
    {
        $this->newLine();
        $this->info('📊 CAPACITY SCENARIOS');
        $this->info('-' . str_repeat('-', 30));

        // Scenario 1: Insufficient capacity for email
        $this->createTestAgent('low_capacity', [
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 1,
            'SKILL' => ['email', 'whatsapp'],
            'STATUS' => 'AVAILABLE'
        ]);

        $this->runTest('Email to low capacity agent', 'low_capacity', 'email', 2, false);

        // Scenario 2: Sufficient capacity for email
        $this->createTestAgent('high_capacity', [
            'MAX_SCOPE' => 10,
            'AVAILABLE_SCOPE' => 5,
            'SKILL' => ['email', 'facebook_page'],
            'STATUS' => 'AVAILABLE'
        ]);

        $this->runTest('Email to high capacity agent', 'high_capacity', 'email', 2, true);

        // Scenario 3: Exact capacity match
        $this->createTestAgent('exact_capacity', [
            'MAX_SCOPE' => 3,
            'AVAILABLE_SCOPE' => 2,
            'SKILL' => ['email', 'webchat'],
            'STATUS' => 'AVAILABLE'
        ]);

        $this->runTest('Email to exact capacity agent', 'exact_capacity', 'email', 2, true);

        // Scenario 4: Zero capacity
        $this->createTestAgent('zero_capacity', [
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 0,
            'SKILL' => ['whatsapp', 'facebook_page'],
            'STATUS' => 'AVAILABLE'
        ]);

        $this->runTest('WhatsApp to zero capacity agent', 'zero_capacity', 'whatsapp', 1, false);
    }

    /**
     * Test skill-related scenarios
     */
    protected function testSkillScenarios(): void
    {
        $this->newLine();
        $this->info('🎯 SKILL MATCHING SCENARIOS');
        $this->info('-' . str_repeat('-', 30));

        // Scenario 1: Agent with required skill
        $this->createTestAgent('email_specialist', [
            'MAX_SCOPE' => 10,
            'AVAILABLE_SCOPE' => 8,
            'SKILL' => ['email'],
            'STATUS' => 'AVAILABLE'
        ]);

        $this->runTest('Email to email specialist', 'email_specialist', 'email', 2, true);

        // Scenario 2: Agent without required skill
        $this->runTest('WhatsApp to email specialist', 'email_specialist', 'whatsapp', 1, false);

        // Scenario 3: Multi-skilled agent
        $this->createTestAgent('multi_skilled', [
            'MAX_SCOPE' => 8,
            'AVAILABLE_SCOPE' => 6,
            'SKILL' => ['email', 'whatsapp', 'facebook_page', 'webchat'],
            'STATUS' => 'AVAILABLE'
        ]);

        $this->runTest('Email to multi-skilled agent', 'multi_skilled', 'email', 2, true);
        $this->runTest('WhatsApp to multi-skilled agent', 'multi_skilled', 'whatsapp', 1, true);
        $this->runTest('Instagram to multi-skilled agent', 'multi_skilled', 'instagram', 1, false);

        // Scenario 4: No skills agent
        $this->createTestAgent('no_skills', [
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 3,
            'SKILL' => [],
            'STATUS' => 'AVAILABLE'
        ]);

        $this->runTest('Email to no-skills agent', 'no_skills', 'email', 2, false);
    }

    /**
     * Test status-related scenarios
     */
    protected function testStatusScenarios(): void
    {
        $this->newLine();
        $this->info('🔄 STATUS SCENARIOS');
        $this->info('-' . str_repeat('-', 30));

        // Scenario 1: Available agent
        $this->createTestAgent('available_agent', [
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 3,
            'SKILL' => ['email', 'whatsapp'],
            'STATUS' => 'AVAILABLE'
        ]);

        $this->runTest('Email to available agent', 'available_agent', 'email', 2, true);

        // Scenario 2: Occupied agent
        $this->createTestAgent('occupied_agent', [
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 3,
            'SKILL' => ['email', 'whatsapp'],
            'STATUS' => 'OCCUPIED'
        ]);

        $this->runTest('Email to occupied agent', 'occupied_agent', 'email', 2, false);

        // Scenario 3: Offline agent
        $this->createTestAgent('offline_agent', [
            'MAX_SCOPE' => 8,
            'AVAILABLE_SCOPE' => 6,
            'SKILL' => ['email', 'facebook_page', 'whatsapp'],
            'STATUS' => 'OFFLINE'
        ]);

        $this->runTest('WhatsApp to offline agent', 'offline_agent', 'whatsapp', 1, false);

        // Scenario 4: Break status agent
        $this->createTestAgent('break_agent', [
            'MAX_SCOPE' => 4,
            'AVAILABLE_SCOPE' => 2,
            'SKILL' => ['webchat', 'email'],
            'STATUS' => 'BREAK'
        ]);

        $this->runTest('Website to break agent', 'break_agent', 'webchat', 1, false);
    }

    /**
     * Test mixed complex scenarios
     */
    protected function testMixedScenarios(): void
    {
        $this->newLine();
        $this->info('🎭 MIXED COMPLEX SCENARIOS');
        $this->info('-' . str_repeat('-', 30));

        // Create multiple agents with different profiles
        $this->createTestAgent('senior_agent', [
            'MAX_SCOPE' => 12,
            'AVAILABLE_SCOPE' => 8,
            'SKILL' => ['email', 'whatsapp', 'facebook_page', 'webchat', 'instagram'],
            'STATUS' => 'AVAILABLE',
            'BUSYSINCE' => Carbon::now()->subHours(2)->format('Y-m-d H:i:s')
        ]);

        $this->createTestAgent('junior_agent', [
            'MAX_SCOPE' => 6,
            'AVAILABLE_SCOPE' => 4,
            'SKILL' => ['whatsapp', 'facebook_page'],
            'STATUS' => 'AVAILABLE',
            'BUSYSINCE' => Carbon::now()->subMinutes(30)->format('Y-m-d H:i:s')
        ]);

        $this->createTestAgent('specialist_agent', [
            'MAX_SCOPE' => 8,
            'AVAILABLE_SCOPE' => 2,
            'SKILL' => ['email'],
            'STATUS' => 'AVAILABLE',
            'BUSYSINCE' => Carbon::now()->subHours(1)->format('Y-m-d H:i:s')
        ]);

        // Test agent selection logic
        $this->testMultiAgentSelection(['senior_agent', 'junior_agent', 'specialist_agent'], 'email', 2);
        $this->testMultiAgentSelection(['senior_agent', 'junior_agent'], 'whatsapp', 1);
    }

    /**
     * Test load scenarios with multiple messages
     */
    protected function testLoadScenarios(): void
    {
        $this->newLine();
        $this->info('⚡ LOAD TESTING SCENARIOS');
        $this->info('-' . str_repeat('-', 30));

        // Create agent with limited capacity
        $this->createTestAgent('load_test_agent', [
            'MAX_SCOPE' => 5,
            'AVAILABLE_SCOPE' => 5,
            'SKILL' => ['email', 'whatsapp', 'facebook_page'],
            'STATUS' => 'AVAILABLE'
        ]);

        $this->info('Testing sequential message assignment...');

        // Send multiple messages to test capacity depletion
        $messages = [
            ['source' => 'whatsapp', 'weight' => 1, 'expected' => true],
            ['source' => 'facebook_page', 'weight' => 1, 'expected' => true],
            ['source' => 'email', 'weight' => 2, 'expected' => true],
            ['source' => 'whatsapp', 'weight' => 1, 'expected' => true],
            ['source' => 'facebook_page', 'weight' => 1, 'expected' => false], // Should fail - no capacity
            ['source' => 'email', 'weight' => 2, 'expected' => false],   // Should fail - no capacity
        ];

        $currentCapacity = 5;
        foreach ($messages as $index => $message) {
            $testName = "Message " . ($index + 1) . " ({$message['source']})";
            $result = $this->runTest($testName, 'load_test_agent', $message['source'], $message['weight'], $message['expected']);

            if ($result) {
                $currentCapacity -= $message['weight'];
                $this->comment("   Remaining capacity: {$currentCapacity}");

                // Update agent capacity in Redis for next test
                Redis::hSet('agent:load_test_agent', 'AVAILABLE_SCOPE', $currentCapacity);
                if ($currentCapacity <= 0) {
                    Redis::hSet('agent:load_test_agent', 'STATUS', 'OCCUPIED');
                }
            }
        }
    }

    /**
     * Test multi-agent selection logic
     */
    protected function testMultiAgentSelection(array $agentIds, string $source, int $weight): void
    {
        $this->comment("\nTesting agent selection for {$source} (weight: {$weight}):");

        $agents = [];
        foreach ($agentIds as $agentId) {
            $agentData = Redis::hGetAll("agent:{$agentId}");
            if (!empty($agentData)) {
                $agentData['CONTACT_TYPE'] = json_decode($agentData['CONTACT_TYPE'] ?? '[]', true);
                $agentData['SKILL'] = json_decode($agentData['SKILL'] ?? '[]', true);
                $agents[] = $agentData;
            }
        }

        $feasibleAgents = $this->filterFeasibleAgents($agents, $source, $weight);

        if (empty($feasibleAgents)) {
            $this->error("   No feasible agents found");
            return;
        }

        $selectedAgent = $this->selectAgentByLongestFree($feasibleAgents);
        $this->info("   Selected agent: {$selectedAgent['AGENT_ID']} (free since: {$selectedAgent['BUSYSINCE']})");

        foreach ($agents as $agent) {
            $isFeasible = in_array($agent, $feasibleAgents);
            $isSelected = $agent['AGENT_ID'] === $selectedAgent['AGENT_ID'];
            $status = $isFeasible ? ($isSelected ? '🎯 SELECTED' : '✅ FEASIBLE') : '❌ REJECTED';
            $this->line("   {$agent['AGENT_ID']}: {$status}");
        }
    }

    /**
     * Create a test agent with specified configuration
     */
    protected function createTestAgent(string $agentId, array $config): void
    {
        $agent = [
            'AGENT_ID' => $agentId,
            'AGENT_TYPE' => $config['AGENT_TYPE'] ?? 'NORMAL',
            'STATUS' => $config['STATUS'] ?? 'AVAILABLE',
            'MAX_SCOPE' => (string)($config['MAX_SCOPE'] ?? 5),
            'AVAILABLE_SCOPE' => (string)($config['AVAILABLE_SCOPE'] ?? 5),
            'CONTACT_TYPE' => json_encode($config['CONTACT_TYPE'] ?? []),
            'SKILL' => json_encode($config['SKILL'] ?? []),
            'BUSYSINCE' => $config['BUSYSINCE'] ?? Carbon::now()->format('Y-m-d H:i:s')
        ];

        Redis::hMSet("agent:{$agentId}", $agent);
        $this->testAgents[] = $agentId;
    }

    /**
     * Run a specific test case
     */
    protected function runTest(string $testName, string $agentId, string $source, int $weight, bool $expectedResult): bool
    {
        $agent = Redis::hGetAll("agent:{$agentId}");
        $agent['CONTACT_TYPE'] = json_decode($agent['CONTACT_TYPE'] ?? '[]', true);
        $agent['SKILL'] = json_decode($agent['SKILL'] ?? '[]', true);

        // Apply filtering logic
        $statusOk = $agent['STATUS'] === 'AVAILABLE';
        $hasSkill = in_array($source, $agent['SKILL']);
        $capacityOk = (int)$agent['AVAILABLE_SCOPE'] >= $weight;

        $actualResult = $statusOk && $hasSkill && $capacityOk;
        $testPassed = $actualResult === $expectedResult;

        // Display test result
        $resultIcon = $testPassed ? '✅' : '❌';
        $expectedIcon = $expectedResult ? '✅' : '❌';
        $actualIcon = $actualResult ? '✅' : '❌';

        $this->line("   {$resultIcon} {$testName}");
        $this->line("      Expected: {$expectedIcon} | Actual: {$actualIcon}");
        $this->line("      Status: {$agent['STATUS']} | Skill: " . json_encode($agent['SKILL']) . " | Capacity: {$agent['AVAILABLE_SCOPE']}/{$agent['MAX_SCOPE']}");

        if (!$testPassed) {
            $this->error("      ⚠️  TEST FAILED!");
        }

        // Record result
        $this->testResults[] = [
            'test' => $testName,
            'passed' => $testPassed,
            'expected' => $expectedResult,
            'actual' => $actualResult,
            'agent' => $agentId,
            'source' => $source,
            'weight' => $weight
        ];

        return $actualResult;
    }

    /**
     * Filter feasible agents (same logic as KafkaConsumerService)
     */
    protected function filterFeasibleAgents(array $agents, string $source, int $messageWeight): array
    {
        $feasibleAgents = [];

        foreach ($agents as $agent) {
            if ($agent['STATUS'] !== 'AVAILABLE') {
                continue;
            }

            if (!in_array($source, $agent['SKILL'])) {
                continue;
            }

            if ((int)$agent['AVAILABLE_SCOPE'] < $messageWeight) {
                continue;
            }

            $feasibleAgents[] = $agent;
        }

        return $feasibleAgents;
    }

    /**
     * Select agent by longest free time (same logic as KafkaConsumerService)
     */
    protected function selectAgentByLongestFree(array $feasibleAgents): array
    {
        $selectedAgent = null;
        $oldestBusySince = null;

        foreach ($feasibleAgents as $agent) {
            $busySince = Carbon::parse($agent['BUSYSINCE']);

            if ($oldestBusySince === null || $busySince->lt($oldestBusySince)) {
                $oldestBusySince = $busySince;
                $selectedAgent = $agent;
            }
        }

        return $selectedAgent;
    }

    /**
     * Display test summary
     */
    protected function displaySummary(): void
    {
        $this->newLine(2);
        $this->info('📈 TEST SUMMARY');
        $this->info('=' . str_repeat('=', 50));

        $totalTests = count($this->testResults);
        $passedTests = array_filter($this->testResults, fn($result) => $result['passed']);
        $failedTests = array_filter($this->testResults, fn($result) => !$result['passed']);

        $passCount = count($passedTests);
        $failCount = count($failedTests);
        $successRate = $totalTests > 0 ? round(($passCount / $totalTests) * 100, 1) : 0;

        $this->info("Total Tests: {$totalTests}");
        $this->info("Passed: {$passCount} ✅");
        $this->info("Failed: {$failCount} ❌");
        $this->info("Success Rate: {$successRate}%");

        if ($failCount > 0) {
            $this->newLine();
            $this->error('Failed Tests:');
            foreach ($failedTests as $test) {
                $this->error("  - {$test['test']} (Expected: " . ($test['expected'] ? 'PASS' : 'FAIL') . ", Got: " . ($test['actual'] ? 'PASS' : 'FAIL') . ")");
            }
        }

        $this->newLine();
        $this->info('Test completed! 🎉');
    }

    /**
     * Clean up test data
     */
    protected function cleanupTestData(): void
    {
        foreach ($this->testAgents as $agentId) {
            Redis::del("agent:{$agentId}");
        }
        $this->testAgents = [];
    }
}
