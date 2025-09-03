<?php

namespace App\Console\Commands\Testing;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class ReleaseAgent extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'agent:release {agentId} {source} {--weight=1}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Release an agent from a specific source/conversation type';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $agentId = $this->argument('agentId');
        $source = $this->argument('source');
        $weight = (int) $this->option('weight');

        // Get current agent data
        $agentData = Redis::hGetAll("agent:{$agentId}");

        if (empty($agentData)) {
            $this->error("Agent {$agentId} not found");
            return 1;
        }

        // Decode JSON fields
        $contactTypes = json_decode($agentData['CONTACT_TYPE'] ?? '[]', true);
        $skills = json_decode($agentData['SKILL'] ?? '[]', true);

        // Remove the source from contact types
        $contactTypes = array_values(array_diff($contactTypes, [$source]));

        // Increase available scope
        $currentScope = (int) $agentData['AVAILABLE_SCOPE'];
        $newScope = $currentScope + $weight;
        $maxScope = (int) $agentData['MAX_SCOPE'];

        // Ensure we don't exceed max scope
        $newScope = min($newScope, $maxScope);

        // Update agent data
        Redis::hSet("agent:{$agentId}", 'AVAILABLE_SCOPE', $newScope);
        Redis::hSet("agent:{$agentId}", 'CONTACT_TYPE', json_encode($contactTypes));
        Redis::hSet("agent:{$agentId}", 'BUSYSINCE', now()->format('Y-m-d H:i:s'));

        // Update status to AVAILABLE if they have scope and no active contact types
        if ($newScope > 0 && empty($contactTypes)) {
            Redis::hSet("agent:{$agentId}", 'STATUS', 'AVAILABLE');
            $this->info("Agent {$agentId} is now AVAILABLE");
        }

        $this->info("Agent {$agentId} released from {$source}");
        $this->info("Available scope: {$currentScope} -> {$newScope}");
        $this->info("Contact types: " . json_encode($contactTypes));

        Log::info("Agent released", [
            'agentId' => $agentId,
            'source' => $source,
            'weight' => $weight,
            'oldScope' => $currentScope,
            'newScope' => $newScope,
            'contactTypes' => $contactTypes,
            'status' => $newScope > 0 && empty($contactTypes) ? 'AVAILABLE' : $agentData['STATUS']
        ]);

        // Try to process pending messages if agent is now available
        if ($newScope > 0) {
            $this->info("Checking for pending messages...");
            $this->call('kafka:process-pending');
        }

        return 0;
    }
}
