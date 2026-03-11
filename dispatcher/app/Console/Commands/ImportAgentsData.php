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
                "AVAILABLE_SCOPE" => 4,
                "CONTACT_TYPE" => [],
                "SKILL" => ["facebook_page", "facebook messenger", "whatsapp", "webchat", "corporate app", "instagram", "email"],
                "BUSYSINCE" => "2025-01-01 08:00:00"
            ],
            [
                "AGENT_ID" => "2",
                "AGENT_TYPE" => "NORMAL",
                "STATUS" => "AVAILABLE",
                "MAX_SCOPE" => 3,
                "AVAILABLE_SCOPE" => 3,
                "CONTACT_TYPE" => [],
                "SKILL" => ["whatsapp", "email", "webchat"],
                "BUSYSINCE" => "2025-01-01 08:30:00"
            ],
            [
                "AGENT_ID" => "3",
                "AGENT_TYPE" => "NORMAL",
                "STATUS" => "AVAILABLE",
                "MAX_SCOPE" => 2,
                "AVAILABLE_SCOPE" => 2,
                "CONTACT_TYPE" => [],
                "SKILL" => ["facebook_page", "instagram", "email"],
                "BUSYSINCE" => "2025-01-01 09:00:00"
            ],
            [
                "AGENT_ID" => "4",
                "AGENT_TYPE" => "SENIOR",
                "STATUS" => "AVAILABLE",
                "MAX_SCOPE" => 5,
                "AVAILABLE_SCOPE" => 5,
                "CONTACT_TYPE" => [],
                "SKILL" => ["facebook_page", "facebook messenger", "whatsapp", "webchat", "corporate app", "instagram", "email"],
                "BUSYSINCE" => "2025-01-01 07:45:00"
            ],
            [
                "AGENT_ID" => "5",
                "AGENT_TYPE" => "NORMAL",
                "STATUS" => "AVAILABLE",
                "MAX_SCOPE" => 3,
                "AVAILABLE_SCOPE" => 3,
                "CONTACT_TYPE" => [],
                "SKILL" => ["whatsapp", "webchat", "corporate app"],
                "BUSYSINCE" => "2025-01-01 08:15:00"
            ],
            [
                "AGENT_ID" => "6",
                "AGENT_TYPE" => "NORMAL",
                "STATUS" => "BREAK",
                "MAX_SCOPE" => 2,
                "AVAILABLE_SCOPE" => 2,
                "CONTACT_TYPE" => [],
                "SKILL" => ["email", "webchat"],
                "BUSYSINCE" => "2025-01-01 10:00:00"
            ],
            [
                "AGENT_ID" => "7",
                "AGENT_TYPE" => "NORMAL",
                "STATUS" => "OCCUPIED",
                "MAX_SCOPE" => 4,
                "AVAILABLE_SCOPE" => 0,
                "CONTACT_TYPE" => ["whatsapp", "email", "facebook_page"],
                "SKILL" => ["facebook_page", "whatsapp", "email"],
                "BUSYSINCE" => "2025-01-01 09:30:00"
            ],
            [
                "AGENT_ID" => "8",
                "AGENT_TYPE" => "JUNIOR",
                "STATUS" => "AVAILABLE",
                "MAX_SCOPE" => 2,
                "AVAILABLE_SCOPE" => 2,
                "CONTACT_TYPE" => [],
                "SKILL" => ["email", "webchat"],
                "BUSYSINCE" => "2025-01-01 08:45:00"
            ],
            [
                "AGENT_ID" => "9",
                "AGENT_TYPE" => "SENIOR",
                "STATUS" => "AVAILABLE",
                "MAX_SCOPE" => 4,
                "AVAILABLE_SCOPE" => 4,
                "CONTACT_TYPE" => [],
                "SKILL" => ["facebook_page", "facebook messenger", "instagram", "whatsapp"],
                "BUSYSINCE" => "2025-01-01 07:30:00"
            ],
            [
                "AGENT_ID" => "10",
                "AGENT_TYPE" => "NORMAL",
                "STATUS" => "OFFLINE",
                "MAX_SCOPE" => 3,
                "AVAILABLE_SCOPE" => 3,
                "CONTACT_TYPE" => [],
                "SKILL" => ["whatsapp", "email", "corporate app"],
                "BUSYSINCE" => "2025-01-01 17:00:00"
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
