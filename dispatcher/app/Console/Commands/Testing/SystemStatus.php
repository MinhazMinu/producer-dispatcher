<?php

namespace App\Console\Commands\Testing;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class SystemStatus extends Command
{
    protected $signature = 'system:status';
    protected $description = 'Show comprehensive system status including agents, queues, and capabilities';

    public function handle()
    {
        $this->info('🚀 Kafka Agent Assignment System - Status Overview');
        $this->info('==================================================');

        $this->showAgentStatus();
        $this->showQueueStatus();
        $this->showSystemCapabilities();
        $this->showAvailableCommands();
    }

    private function showAgentStatus(): void
    {
        $this->info("\n👥 Agent Status:");
        $this->info("================");

        $agentKeys = Redis::keys('agent:*');
        $totalAgents = count($agentKeys);
        $availableAgents = 0;
        $occupiedAgents = 0;
        $breakAgents = 0;

        if ($totalAgents === 0) {
            $this->warn("⚠️  No agents found. Run: php artisan redis:import-agents");
            return;
        }

        foreach ($agentKeys as $key) {
            $agent = Redis::hGetAll($key);
            $status = $agent['STATUS'] ?? 'UNKNOWN';

            switch ($status) {
                case 'AVAILABLE':
                    $availableAgents++;
                    break;
                case 'OCCUPIED':
                    $occupiedAgents++;
                    break;
                case 'BREAK':
                    $breakAgents++;
                    break;
            }
        }

        $this->info("📊 Total Agents: {$totalAgents}");
        $this->info("   ✅ Available: {$availableAgents}");
        $this->info("   🔴 Occupied: {$occupiedAgents}");
        $this->info("   ⏸️  On Break: {$breakAgents}");

        // Show some agent details
        if ($totalAgents > 0) {
            $this->info("\n📋 Sample Agent Details:");
            $sampleKey = array_slice($agentKeys, 0, 3);

            foreach ($sampleKey as $key) {
                $agent = Redis::hGetAll($key);
                $agentId = $agent['AGENT_ID'] ?? 'Unknown';
                $skills = json_decode($agent['SKILL'] ?? '[]', true);
                $scope = $agent['AVAILABLE_SCOPE'] ?? 0;
                $maxScope = $agent['MAX_SCOPE'] ?? 0;
                $status = $agent['STATUS'] ?? 'Unknown';

                $skillsText = implode(', ', $skills);
                $this->info("   • {$agentId}: {$status} ({$scope}/{$maxScope}) - Skills: {$skillsText}");
            }
        }
    }

    private function showQueueStatus(): void
    {
        $this->info("\n📬 Queue Status:");
        $this->info("================");

        $queues = [
            'pending_messages_high' => 'High Priority',
            'pending_messages_medium' => 'Medium Priority',
            'pending_messages_low' => 'Low Priority'
        ];

        $totalMessages = 0;

        foreach ($queues as $queueKey => $label) {
            $length = Redis::lLen($queueKey);
            $totalMessages += $length;

            $icon = $length > 0 ? '📨' : '✅';
            $this->info("   {$icon} {$label}: {$length} messages");

            if ($length > 0 && $length <= 3) {
                // Show sample messages for small queues
                for ($i = 0; $i < $length; $i++) {
                    $messageJson = Redis::lIndex($queueKey, $i);
                    if ($messageJson) {
                        $message = json_decode($messageJson, true);
                        $source = $message['source'] ?? 'unknown';
                        $id = $message['conversationId'] ?? 'unknown';
                        $this->info("     • {$id} ({$source})");
                    }
                }
            } elseif ($length > 3) {
                $this->info("     • ... {$length} messages waiting");
            }
        }

        if ($totalMessages === 0) {
            $this->info("🎉 All queues are empty - system is running smoothly!");
        } else {
            $this->info("\n📊 Total Pending Messages: {$totalMessages}");
        }
    }

    private function showSystemCapabilities(): void
    {
        $this->info("\n🎯 System Capabilities:");
        $this->info("=======================");

        $capabilities = [
            "✅ Intelligent Agent Assignment (skill-based matching)",
            "✅ Priority-Based Queue Processing (High/Medium/Low)",
            "✅ Revolutionary Skill-Based Queue Processing",
            "✅ Capacity Management (weight-based allocation)",
            "✅ Multi-Channel Support (WhatsApp, Email, Facebook, etc.)",
            "✅ Real-time Agent Status Updates",
            "✅ Conversation Persistence",
            "✅ Automatic Queue Processing on Agent Release",
            "✅ Comprehensive Testing Suite",
            "✅ Performance Monitoring"
        ];

        foreach ($capabilities as $capability) {
            $this->info("   {$capability}");
        }

        $this->info("\n🚀 Latest Enhancement:");
        $this->info("   🎯 FIFO Bottleneck SOLVED - Agents get matching messages instantly!");
    }

    private function showAvailableCommands(): void
    {
        $this->info("\n📋 Key Commands:");
        $this->info("=================");

        $commands = [
            "🔧 Setup & Management:" => [
                "redis:import-agents" => "Import/refresh agent data",
                "kafka:process-pending" => "Process pending messages",
                "agent:release {id} {source}" => "Release agent from duty"
            ],
            "📊 Monitoring:" => [
                "show:priority-queues" => "View all queue status",
                "debug:agent-selection" => "Debug agent selection process",
                "system:status" => "This status overview"
            ],
            "🧪 Testing:" => [
                "test:queue-fairness" => "Test skill-based processing",
                "test:edge-cases" => "Comprehensive edge case testing",
                "test:comprehensive-agents" => "Full system test",
                "test:skill-based-queue" => "Validate queue fairness"
            ]
        ];

        foreach ($commands as $category => $categoryCommands) {
            $this->info("\n{$category}");
            foreach ($categoryCommands as $command => $description) {
                $this->info("   php artisan {$command} - {$description}");
            }
        }

        $this->info("\n💡 Pro Tip: Run 'test:queue-fairness' to see the skill-based processing in action!");
    }
}
