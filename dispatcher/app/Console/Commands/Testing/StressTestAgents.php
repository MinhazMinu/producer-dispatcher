<?php

namespace App\Console\Commands\Testing;

use App\Services\KafkaConsumerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class StressTestAgents extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:stress-agents';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Stress test the agent assignment system with many email messages';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔥 Stress Testing Agent Assignment System');
        $this->info('=========================================');

        // Send multiple email messages (weight = 2) to exhaust agent capacity
        $emailCount = 15; // More than total agent capacity

        $this->info("Sending {$emailCount} email messages (weight=2 each)...\n");

        for ($i = 1; $i <= $emailCount; $i++) {
            $message = [
                "source" => "email",
                "conversationId" => "stress_email_" . str_pad($i, 3, '0', STR_PAD_LEFT),
                "conversationType" => "new",
                "sender" => "stress_test_{$i}@example.com",
                "timestamp" => time(),
                "traceId" => "stress-email-{$i}-" . uniqid()
            ];

            $this->processMessage($message, $i);

            if ($i % 5 == 0) {
                $this->showQuickStats();
            }
        }

        $this->info("\n🏁 Stress test completed!");
        $this->showDetailedStats();

        return 0;
    }

    private function processMessage(array $message, int $number)
    {
        try {
            $consumer = new KafkaConsumerService('test-topic');

            $reflection = new \ReflectionClass($consumer);

            $validateMethod = $reflection->getMethod('validateRequiredFields');
            $validateMethod->setAccessible(true);
            $isValid = $validateMethod->invoke($consumer, $message, 'test-topic');

            if (!$isValid) {
                $this->error("❌ Message {$number}: Validation failed");
                return;
            }

            $conversationMethod = $reflection->getMethod('handleConversationTypeLogic');
            $conversationMethod->setAccessible(true);
            $agentId = $conversationMethod->invoke($consumer, $message);

            $processMethod = $reflection->getMethod('processValidatedMessage');
            $processMethod->setAccessible(true);
            $processMethod->invoke($consumer, $message, $agentId);

            $assignedAgent = Redis::get("conversation:{$message['conversationId']}");
            if ($assignedAgent) {
                $this->line("✅ Email {$number}: Agent {$assignedAgent}");
            } else {
                $this->warn("⚠️  Email {$number}: QUEUED (no agents available)");
            }
        } catch (\Exception $e) {
            $this->error("❌ Email {$number}: Error - " . $e->getMessage());
        }
    }

    private function showQuickStats()
    {
        $available = 0;
        $occupied = 0;
        $break = 0;
        $offline = 0;

        for ($i = 1; $i <= 10; $i++) {
            $agentData = Redis::hGetAll("agent:{$i}");
            if (!empty($agentData)) {
                switch ($agentData['STATUS']) {
                    case 'AVAILABLE':
                        $available++;
                        break;
                    case 'OCCUPIED':
                        $occupied++;
                        break;
                    case 'BREAK':
                        $break++;
                        break;
                    case 'OFFLINE':
                        $offline++;
                        break;
                }
            }
        }

        $pendingCount = Redis::lLen('pending_messages');
        $this->line("📊 Status: Available({$available}) Occupied({$occupied}) Break({$break}) Offline({$offline}) | Pending: {$pendingCount}");
    }

    private function showDetailedStats()
    {
        $this->line("\n📋 Final Agent Status:");

        $totalAssigned = 0;
        $totalCapacityUsed = 0;

        for ($i = 1; $i <= 10; $i++) {
            $agentData = Redis::hGetAll("agent:{$i}");
            if (!empty($agentData)) {
                $messageCount = Redis::lLen("agent:{$i}:messages");
                $capacityUsed = (int)$agentData['MAX_SCOPE'] - (int)$agentData['AVAILABLE_SCOPE'];
                $totalAssigned += $messageCount;
                $totalCapacityUsed += $capacityUsed;

                $statusIcon = match ($agentData['STATUS']) {
                    'AVAILABLE' => '🟢',
                    'OCCUPIED' => '🔴',
                    'BREAK' => '🟡',
                    'OFFLINE' => '⚫',
                    default => '⚪'
                };

                $this->line("Agent {$i}: {$statusIcon} {$agentData['STATUS']} | Capacity: {$capacityUsed}/{$agentData['MAX_SCOPE']} | Messages: {$messageCount} | Type: {$agentData['AGENT_TYPE']}");
            }
        }

        $pendingCount = Redis::lLen('pending_messages');

        $this->line("\n📊 Summary:");
        $this->line("Total Messages Assigned: {$totalAssigned}");
        $this->line("Total Capacity Used: {$totalCapacityUsed}");
        $this->line("Messages in Pending Queue: {$pendingCount}");
        $this->line("Success Rate: " . round(($totalAssigned / 15) * 100, 1) . "%");

        if ($pendingCount > 0) {
            $this->line("\n📝 Pending Messages Preview:");
            for ($i = 0; $i < min(3, $pendingCount); $i++) {
                $messageJson = Redis::lIndex('pending_messages', $i);
                if ($messageJson) {
                    $message = json_decode($messageJson, true);
                    $this->line("- {$message['conversationId']} from {$message['sender']}");
                }
            }
            if ($pendingCount > 3) {
                $this->line("... and " . ($pendingCount - 3) . " more");
            }
        }
    }
}
