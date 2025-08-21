<?php

require_once __DIR__ . '/vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\KafkaProducerService;

try {
    $kafkaProducer = new KafkaProducerService();

    $success = $kafkaProducer->sendHandlerMessage(
        source: 'WHATSAPP',
        traceId: 'test-' . time(),
        sender: '1234567890',
        timestamp: time(),
        message: 'Test message from PHP',
        attachmentIds: [],
        attachments: [],
        subject: 'Test Subject',
        handlerId: 1,
        handlerName: 'Test Handler'
    );

    if ($success) {
        echo "✅ Message sent to Kafka successfully!\n";
    } else {
        echo "❌ Failed to send message to Kafka\n";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
