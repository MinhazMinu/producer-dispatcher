<?php

namespace App\Console\Commands;

use App\Services\KafkaConsumerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ConsumeHighPriorityMessages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kafka:consume-high
                          {--timeout=0 : Timeout in seconds (0 for infinite)}
                          {--group= : Override consumer group ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Consume high priority messages from inbound_high Kafka topic';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting High Priority Kafka Consumer...');

        try {
            $consumerGroup = $this->option('group') ??
                config('kafka.consumer_topics.inbound_high.group_id', 'dispatcher-high-priority');

            $this->info("Consumer Group: {$consumerGroup}");
            $this->info("Topic: inbound_high");
            $this->info("Timeout: " . ($this->option('timeout') ?: 'infinite'));

            Log::info('High Priority Kafka Consumer started via command', [
                'consumer_group' => $consumerGroup,
                'topic' => 'inbound_high',
                'timeout' => $this->option('timeout')
            ]);

            $consumer = new KafkaConsumerService('inbound_high', $consumerGroup);

            // Set up timeout if specified
            $timeout = (int) $this->option('timeout');
            if ($timeout > 0) {
                $this->info("Will stop consuming after {$timeout} seconds...");
                pcntl_alarm($timeout);
                pcntl_signal(SIGALRM, function () {
                    $this->info('Timeout reached, stopping consumer...');
                    exit(0);
                });
            }

            // Handle graceful shutdown
            pcntl_signal(SIGTERM, function () {
                $this->info('Received SIGTERM, shutting down gracefully...');
                Log::info('High Priority Kafka Consumer received SIGTERM');
                exit(0);
            });

            pcntl_signal(SIGINT, function () {
                $this->info('Received SIGINT, shutting down gracefully...');
                Log::info('High Priority Kafka Consumer received SIGINT');
                exit(0);
            });

            $this->info('Consumer is running. Press Ctrl+C to stop.');
            $consumer->consume();
        } catch (\Exception $e) {
            $this->error('Error starting High Priority Kafka Consumer: ' . $e->getMessage());
            Log::error('High Priority Kafka Consumer failed to start', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
