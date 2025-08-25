<?php

namespace App\Console\Commands;

use App\Services\KafkaConsumerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ConsumeAllMessages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kafka:consume-all
                          {--timeout=0 : Timeout in seconds (0 for infinite)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Consume messages from both inbound_high and inbound_low Kafka topics simultaneously';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting All Kafka Consumers...');

        try {
            $timeout = (int) $this->option('timeout');

            $this->info("Topics: inbound_high, inbound_low");
            $this->info("Timeout: " . ($timeout ?: 'infinite'));

            Log::info('All Kafka Consumers started via command', [
                'topics' => ['inbound_high', 'inbound_low'],
                'timeout' => $timeout
            ]);

            // Set up timeout if specified
            if ($timeout > 0) {
                $this->info("Will stop consuming after {$timeout} seconds...");
                pcntl_alarm($timeout);
                pcntl_signal(SIGALRM, function () {
                    $this->info('Timeout reached, stopping all consumers...');
                    exit(0);
                });
            }

            // Handle graceful shutdown
            pcntl_signal(SIGTERM, function () {
                $this->info('Received SIGTERM, shutting down all consumers gracefully...');
                Log::info('All Kafka Consumers received SIGTERM');
                exit(0);
            });

            pcntl_signal(SIGINT, function () {
                $this->info('Received SIGINT, shutting down all consumers gracefully...');
                Log::info('All Kafka Consumers received SIGINT');
                exit(0);
            });

            // Create consumers for both topics
            $highPriorityConsumer = new KafkaConsumerService(
                'inbound_high',
                config('kafka.consumer_topics.inbound_high.group_id', 'dispatcher-high-priority')
            );

            $lowPriorityConsumer = new KafkaConsumerService(
                'inbound_low',
                config('kafka.consumer_topics.inbound_low.group_id', 'dispatcher-low-priority')
            );

            $this->info('Consumers are running. Press Ctrl+C to stop.');

            // Fork processes to run consumers simultaneously
            $highPid = pcntl_fork();

            if ($highPid == -1) {
                throw new \Exception('Failed to fork process for high priority consumer');
            } elseif ($highPid == 0) {
                // Child process - High Priority Consumer
                $this->info('[High Priority] Consumer started in child process');
                $highPriorityConsumer->consume();
                exit(0);
            } else {
                // Parent process - Low Priority Consumer
                $this->info('[Low Priority] Consumer started in parent process');
                $lowPriorityConsumer->consume();

                // Wait for child process to finish
                pcntl_waitpid($highPid, $status);
            }
        } catch (\Exception $e) {
            $this->error('Error starting Kafka Consumers: ' . $e->getMessage());
            Log::error('All Kafka Consumers failed to start', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
