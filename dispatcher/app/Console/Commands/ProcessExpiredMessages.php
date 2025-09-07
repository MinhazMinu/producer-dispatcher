<?php

namespace App\Console\Commands;

use App\Services\MessageAcknowledgmentService;
use Illuminate\Console\Command;

class ProcessExpiredMessages extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'messages:process-expired';

    /**
     * The console command description.
     */
    protected $description = 'Process expired pending messages and handle retries';

    /**
     * Execute the console command.
     */
    public function handle(MessageAcknowledgmentService $ackService)
    {
        $this->info('Processing expired pending messages...');

        try {
            // Get stats before processing
            $statsBefore = $ackService->getAcknowledgmentStats();
            $this->info("Pending messages before processing: {$statsBefore['total_pending']}");
            $this->info("Expired messages: {$statsBefore['expired_count']}");

            // Process expired messages
            $ackService->handleExpiredMessages();

            // Get stats after processing
            $statsAfter = $ackService->getAcknowledgmentStats();
            $this->info("Pending messages after processing: {$statsAfter['total_pending']}");

            $processed = $statsBefore['total_pending'] - $statsAfter['total_pending'];
            $this->info("✅ Processed {$processed} expired messages");

            if (!empty($statsAfter['by_status'])) {
                $this->info('Current status breakdown:');
                foreach ($statsAfter['by_status'] as $status => $count) {
                    $this->line("  - {$status}: {$count}");
                }
            }
        } catch (\Exception $e) {
            $this->error("Error processing expired messages: " . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
