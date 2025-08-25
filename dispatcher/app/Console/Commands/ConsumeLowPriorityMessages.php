<?php

namespace App\Console\Commands;

use App\Services\KafkaConsumerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ConsumeLowPriorityMessages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kafka:consume-low
                          {--timeout=0 : Timeout in seconds (0 for infinite)}
                          {--group= : Override consumer group ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Consume low priority messages from inbound_low Kafka topic';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting Low Priority Kafka Consumer...');

        try {
            $consumerGroup = $this->option('group') ??
                config('kafka.consumer_topics.inbound_low.group_id', 'dispatcher-low-priority');

            $this->info("Consumer Group: {$consumerGroup}");
            $this->info("Topic: inbound_low");
            $this->info("Timeout: " . ($this->option('timeout') ?: 'infinite'));

            Log::info('Low Priority Kafka Consumer started via command', [
                'consumer_group' => $consumerGroup,
                'topic' => 'inbound_low',
                'timeout' => $this->option('timeout')
            ]);

            $consumer = new KafkaConsumerService('inbound_low', $consumerGroup);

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
                Log::info('Low Priority Kafka Consumer received SIGTERM');
                exit(0);
            });

            pcntl_signal(SIGINT, function () {
                $this->info('Received SIGINT, shutting down gracefully...');
                Log::info('Low Priority Kafka Consumer received SIGINT');
                exit(0);
            });

            $this->info('Consumer is running. Press Ctrl+C to stop.');
            $consumer->consume();
        } catch (\Exception $e) {
            $this->error('Error starting Low Priority Kafka Consumer: ' . $e->getMessage());
            Log::error('Low Priority Kafka Consumer failed to start', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
