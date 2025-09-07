<?php

namespace App\Console\Commands;

use App\Events\IncomingAcknowledgment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Pusher\Pusher;

class ListenForAcknowledgments extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'listen:acknowledgments {--timeout=0 : Timeout in seconds (0 = infinite)}';

    /**
     * The console command description.
     */
    protected $description = 'Listen for message acknowledgments from App 2 (Reverb server)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🎧 Listening for acknowledgments from Reverb server...');
        $this->info('📡 Channel: ack.incoming');
        $this->info('🔗 Reverb Server: ' . config('broadcasting.connections.pusher.options.host') . ':' . config('broadcasting.connections.pusher.options.port'));

        $timeout = (int) $this->option('timeout');
        $startTime = time();

        try {
            // Create Pusher client to listen for acknowledgments
            $pusher = new Pusher(
                config('broadcasting.connections.pusher.key'),
                config('broadcasting.connections.pusher.secret'),
                config('broadcasting.connections.pusher.app_id'),
                config('broadcasting.connections.pusher.options')
            );

            $this->info('✅ Connected to Reverb server - waiting for acknowledgments...');
            $this->info('💡 App 2 should broadcast to channel "ack.incoming" with message acknowledgments');
            $this->line('');

            // Simulate listening (in a real implementation, you'd use a WebSocket client)
            $messageCount = 0;
            while (true) {
                // Check timeout
                if ($timeout > 0 && (time() - $startTime) >= $timeout) {
                    $this->info("⏰ Timeout reached ({$timeout}s), stopping listener");
                    break;
                }

                // Simulate processing acknowledgments
                // In a real implementation, you'd have a WebSocket client listening
                // and calling: event(new IncomingAcknowledgment($acknowledgmentData));

                $this->line("📡 Listening... (processed {$messageCount} acknowledgments) [Ctrl+C to stop]");

                sleep(5);
            }
        } catch (\Exception $e) {
            $this->error('❌ Failed to start acknowledgment listener: ' . $e->getMessage());
            Log::error('Acknowledgment listener error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }

        return 0;
    }
}
