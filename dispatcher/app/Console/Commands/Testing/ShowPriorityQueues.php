<?php

namespace App\Console\Commands\Testing;

use App\Services\KafkaConsumerService;
use App\Enums\MessagePriority;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class ShowPriorityQueues extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'show:priority-queues';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show current state of all priority queues';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('📊 Current Priority Queue Status');
        $this->info('==============================');

        $priorities = [
            ['priority' => MessagePriority::High, 'icon' => '🔴', 'name' => 'HIGH PRIORITY'],
            ['priority' => MessagePriority::Medium, 'icon' => '🟡', 'name' => 'MEDIUM PRIORITY'],
            ['priority' => MessagePriority::Low, 'icon' => '🟢', 'name' => 'LOW PRIORITY']
        ];

        $totalMessages = 0;

        foreach ($priorities as $p) {
            $queueLength = Redis::lLen($p['priority']->queueKey());
            $totalMessages += $queueLength;

            $this->info("\n{$p['icon']} {$p['name']} QUEUE: {$queueLength} messages");
            $this->line("Queue Key: {$p['priority']->queueKey()}");

            if ($queueLength > 0) {
                $this->line("Messages:");
                for ($i = 0; $i < min(10, $queueLength); $i++) {
                    $messageJson = Redis::lIndex($p['priority']->queueKey(), $i);
                    if ($messageJson) {
                        $message = json_decode($messageJson, true);
                        $queuedAt = $message['queued_at'] ?? 'unknown';
                        $waitTime = $queuedAt !== 'unknown' ?
                            now()->diffInSeconds(\Carbon\Carbon::parse($queuedAt)) . 's' : 'unknown';

                        $this->line("  " . ($i + 1) . ". {$message['conversationId']} ({$message['source']}) - waiting: {$waitTime}");
                    }
                }
                if ($queueLength > 10) {
                    $this->line("  ... and " . ($queueLength - 10) . " more messages");
                }
            } else {
                $this->line("  (empty)");
            }
        }

        $this->info("\n📋 SUMMARY:");
        $this->line("Total Queued Messages: {$totalMessages}");

        if ($totalMessages > 0) {
            $this->info("\n💡 To process these messages:");
            $this->line("Run: php artisan kafka:process-pending");
            $this->line("Or release agents: php artisan agent:release {agentId} {source} --weight={weight}");
        }

        // Show priority mapping
        $this->info("\n🎯 Priority Mapping:");
        $this->line("HIGH:   WhatsApp, Instagram, Website, Corporate App, Facebook Messenger");
        $this->line("MEDIUM: Facebook");
        $this->line("LOW:    Email");

        return 0;
    }
}
