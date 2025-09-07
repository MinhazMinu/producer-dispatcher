<?php

namespace App\Console\Commands\Testing;

use App\Events\MessageAssigned;
use Illuminate\Console\Command;

class TestBroadcasting extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'test:broadcasting';

    /**
     * The console command description.
     */
    protected $description = 'Test broadcasting to external Reverb server';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing broadcast to external Reverb server...');

        try {
            // Test broadcasting a message assignment
            event(new MessageAssigned(
                messageId: 'test-' . uniqid(),
                source: 'whatsapp',
                agentId: 1,
                messageContent: 'This is a test message for broadcasting',
                metadata: ['test' => true],
                conversationId: 'test-conversation-123',
                priority: 'high'
            ));

            $this->info('✅ Broadcast event dispatched successfully!');
            $this->info('📡 Channel: whatsapp.1');
            $this->info('🔗 Reverb Server: http://192.168.30.46:8080');
            $this->info('📋 App ID: 4kcmyrxrerfa5rruyszw');
        } catch (\Exception $e) {
            $this->error('❌ Broadcasting failed: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
        }

        return 0;
    }
}
