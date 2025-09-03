<?php

namespace App\Console\Commands\Testing;

use App\Services\KafkaConsumerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class DebugAgentSelection extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'debug:agent-selection';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Debug agent selection process';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Debugging Agent Selection Process');
        $this->info('=================================');

        // Test data
        $source = "whatsapp";
        $messageWeight = 1;

        $this->info("Looking for agents for source: {$source} with weight: {$messageWeight}");

        // Get all agents
        $prefix = config('database.redis.options.prefix', '');
        $agentKeys = Redis::keys('agent:*');
        $this->info("Found agent keys: " . json_encode($agentKeys));
        $this->info("Redis prefix: {$prefix}");

        foreach ($agentKeys as $key) {
            // Remove prefix to get the clean key
            $cleanKey = str_replace($prefix, '', $key);
            $this->info("Full key: {$key}, Clean key: {$cleanKey}");

            $agentData = Redis::hGetAll($cleanKey);

            if (empty($agentData)) {
                $this->warn("Empty agent data for key: {$key}");
                continue;
            }

            $this->info("\nAgent: {$key}");
            $this->info("Raw data: " . json_encode($agentData));

            // Decode JSON fields
            $contactTypes = json_decode($agentData['CONTACT_TYPE'] ?? '[]', true);
            $skills = json_decode($agentData['SKILL'] ?? '[]', true);

            $this->info("Decoded skills: " . json_encode($skills));
            $this->info("Decoded contact types: " . json_encode($contactTypes));

            // Check feasibility criteria
            $status = $agentData['STATUS'];
            $availableScope = (int)$agentData['AVAILABLE_SCOPE'];

            $this->info("Status: {$status}");
            $this->info("Available scope: {$availableScope}");

            // Check criteria one by one
            $statusOk = $status === 'AVAILABLE';
            $skillOk = in_array($source, $skills);
            $scopeOk = $availableScope >= $messageWeight;

            $this->info("Status OK: " . ($statusOk ? 'YES' : 'NO'));
            $this->info("Skill OK: " . ($skillOk ? 'YES' : 'NO'));
            $this->info("Scope OK: " . ($scopeOk ? 'YES' : 'NO'));

            $feasible = $statusOk && $skillOk && $scopeOk;
            $this->info("FEASIBLE: " . ($feasible ? 'YES' : 'NO'));

            if ($feasible) {
                $this->info("✓ Agent {$agentData['AGENT_ID']} is feasible!");
            } else {
                $this->warn("✗ Agent {$agentData['AGENT_ID']} is NOT feasible");
            }
        }

        return 0;
    }
}
