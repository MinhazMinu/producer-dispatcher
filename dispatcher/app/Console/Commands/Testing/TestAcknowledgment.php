<?php

namespace App\Console\Commands\Testing;

use App\Services\MessageAcknowledgmentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class TestAcknowledgment extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'test:acknowledgment';

    /**
     * The console command description.
     */
    protected $description = 'Test the message acknowledgment system';

    /**
     * Execute the console command.
     */
    public function handle(MessageAcknowledgmentService $ackService)
    {
        $this->info('🧪 Testing Message Acknowledgment System');
        $this->info('=====================================');

        try {
            // Test 1: Store a test message and acknowledge it
            $this->info("\n🔍 TEST 1: Store and acknowledge message");
            $messageId = 'test-' . uniqid();
            $agentId = 1;
            $messageData = [
                'messageId' => $messageId,
                'conversationId' => 'test-conversation-123',
                'source' => 'whatsapp',
                'content' => 'Test message for acknowledgment',
                'sender' => 'test-user',
                'timestamp' => now()->toISOString()
            ];

            // Store as pending
            $ackService->storePendingMessage($messageId, $agentId, $messageData);
            $this->info("✅ Message stored as pending: {$messageId}");

            // Check stats
            $stats = $ackService->getAcknowledgmentStats();
            $this->info("📊 Pending messages: {$stats['total_pending']}");

            // Acknowledge the message
            $success = $ackService->acknowledgeMessage($messageId, $agentId, 'processed');
            if ($success) {
                $this->info("✅ Message acknowledged successfully");
            } else {
                $this->error("❌ Failed to acknowledge message");
            }

            // Check stats after acknowledgment
            $statsAfter = $ackService->getAcknowledgmentStats();
            $this->info("📊 Pending messages after acknowledgment: {$statsAfter['total_pending']}");

            // Test 2: Test pending messages for agent
            $this->info("\n🔍 TEST 2: Check pending messages for agent");

            // Store another test message without acknowledging
            $messageId2 = 'test-pending-' . uniqid();
            $ackService->storePendingMessage($messageId2, $agentId, [
                'messageId' => $messageId2,
                'conversationId' => 'test-conversation-456',
                'source' => 'email',
                'content' => 'Another test message',
                'sender' => 'test-user-2',
                'timestamp' => now()->toISOString()
            ]);

            $pendingMessages = $ackService->getPendingMessagesForAgent($agentId);
            $this->info("📋 Pending messages for agent {$agentId}: " . count($pendingMessages));

            foreach ($pendingMessages as $pending) {
                $this->line("  - Message ID: {$pending['message_id']} (Status: {$pending['status']})");
            }

            // Test 3: Test WebSocket acknowledgment flow
            $this->info("\n🔍 TEST 3: WebSocket acknowledgment flow");
            $this->info("🔗 Workflow:");
            $this->line("  1. App 1 (Dispatcher) → Broadcasts message → App 2 (Reverb)");
            $this->line("  2. App 2 → WebSocket → Frontend/Agent");
            $this->line("  3. Frontend → Sends ack → App 2");
            $this->line("  4. App 2 → Broadcasts ack → App 1 (Dispatcher)");

            $this->info("\n📡 Broadcasting channels:");
            $this->line("  • Message assignment: whatsapp.{agentId}");
            $this->line("  • Acknowledgments: ack.incoming");

            // Simulate WebSocket acknowledgment
            $this->info("\n🧪 Simulating WebSocket acknowledgment...");
            $ackSuccess = $ackService->simulateWebSocketAcknowledgment($messageId2, $agentId, 'processed');
            if ($ackSuccess) {
                $this->info("✅ WebSocket acknowledgment processed successfully");
            } else {
                $this->error("❌ WebSocket acknowledgment failed");
            }

            // Test 4: Frontend integration examples
            $this->info("\n� TEST 4: Frontend integration examples");
            $this->info("📝 App 2 (Reverb server) JavaScript code:");
            $this->line("// Listen for messages from App 1");
            $this->line("window.Echo.channel('whatsapp.1')");
            $this->line("    .listen('message.assigned', (data) => {");
            $this->line("        console.log('New message:', data);");
            $this->line("        // Show message to agent");
            $this->line("        displayMessage(data);");
            $this->line("        // Send acknowledgment back to App 1");
            $this->line("        window.Echo.channel('ack.incoming')");
            $this->line("            .whisper('message.acknowledged', {");
            $this->line("                message_id: data.message_id,");
            $this->line("                agent_id: data.agent_id,");
            $this->line("                status: 'delivered'");
            $this->line("            });");
            $this->line("    });");

            // Test 4: Show current stats
            $this->info("\n📊 Current System Stats:");
            $currentStats = $ackService->getAcknowledgmentStats();
            $this->line("Total pending: {$currentStats['total_pending']}");
            $this->line("Expired: {$currentStats['expired_count']}");

            if (!empty($currentStats['by_status'])) {
                $this->line("By status:");
                foreach ($currentStats['by_status'] as $status => $count) {
                    $this->line("  - {$status}: {$count}");
                }
            }

            if (!empty($currentStats['by_agent'])) {
                $this->line("By agent:");
                foreach ($currentStats['by_agent'] as $agent => $count) {
                    $this->line("  - Agent {$agent}: {$count}");
                }
            }

            $this->info("\n🎉 Acknowledgment system test completed!");
            $this->info("💡 Use 'php artisan messages:process-expired' to handle expired messages");
        } catch (\Exception $e) {
            $this->error("❌ Test failed: " . $e->getMessage());
            $this->error("Stack trace: " . $e->getTraceAsString());
            return 1;
        }

        return 0;
    }
}
