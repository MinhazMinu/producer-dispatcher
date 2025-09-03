<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class ImportAgentsData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'redis:import-agents';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports agent data into Redis.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $agentsData = [
            [
                "AGENT_ID" => "1",
                "AGENT_TYPE" => "NORMAL",
                "STATUS" => "AVAILABLE",
                "MAX_SCOPE" => 4,
                "AVAILABLE_SCOPE" => 3,
                "CONTACT_TYPE" => ["facebook"],
                "SKILL" => ["facebook", "facebook messenger", "whatsapp", "website", "corporate app", "instagram", "email"],
                "BUSYSINCE" => "2025-06-30 12:45:40"
            ],
            [
                "AGENT_ID" => "2",
                "AGENT_TYPE" => "NORMAL",
                "STATUS" => "OCCUPIED",
                "MAX_SCOPE" => 2,
                "AVAILABLE_SCOPE" => 0,
                "CONTACT_TYPE" => ["email"],
                "SKILL" => ["whatsapp", "email"],
                "BUSYSINCE" => "2025-06-30 12:45:40"
            ],
            [
                "AGENT_ID" => "3",
                "AGENT_TYPE" => "NORMAL",
                "STATUS" => "BREAK",
                "MAX_SCOPE" => 3,
                "AVAILABLE_SCOPE" => 1,
                "CONTACT_TYPE" => ["email"],
                "SKILL" => ["whatsapp", "email"],
                "BUSYSINCE" => "2025-06-30 12:45:40"
            ]
        ];

        foreach ($agentsData as $agent) {
            $agentId = $agent['AGENT_ID'];
            $redisKey = "agent:{$agentId}";

            // Encode array fields into JSON strings for storage in the hash
            $agent['CONTACT_TYPE'] = json_encode($agent['CONTACT_TYPE']);
            $agent['SKILL'] = json_encode($agent['SKILL']);

            // Use hMSet to store the entire agent's data in a single hash
            Redis::hMSet($redisKey, $agent);

            $this->info("Agent {$agentId} imported successfully.");
        }

        $this->info('All agents have been imported into Redis.');
    }
}
