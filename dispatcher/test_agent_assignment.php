<?php

require_once __DIR__ . '/vendor/autoload.php';

// Test agent assignment logic
use App\Services\KafkaConsumerService;
use App\Enums\HandlerType;

// Test message data
$testMessage = [
    "source" => "whatsapp",
    "conversationId" => "000010",
    "conversationType" => "new",
    "sender" => "8801847270265",
    "timestamp" => 1753187374,
    "traceId" => "test-trace-123"
];

echo "Testing Kafka Consumer Service Agent Assignment\n";
echo "==============================================\n\n";

// Test HandlerType enum
echo "1. Testing HandlerType enum:\n";
$whatsappType = HandlerType::WhatsApp;
echo "WhatsApp weight: " . $whatsappType->weight() . "\n";
echo "Email weight: " . HandlerType::Email->weight() . "\n\n";

// Test message structure
echo "2. Test message:\n";
echo json_encode($testMessage, JSON_PRETTY_PRINT) . "\n\n";

echo "Test completed. You can now:\n";
echo "1. Import agent data: php artisan redis:import-agents\n";
echo "2. Start consuming messages\n";
echo "3. Use 'php artisan agent:release {agentId} {source}' to release agents\n";
echo "4. Use 'php artisan kafka:process-pending' to process queued messages\n";
