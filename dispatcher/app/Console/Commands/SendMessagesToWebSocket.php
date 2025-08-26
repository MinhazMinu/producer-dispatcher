<?php

namespace App\Console\Commands;

use App\Services\WebSocketMessageProcessor;
use Illuminate\Console\Command;

class SendMessagesToWebSocket extends Command
{
    protected $signature = 'websocket:process';
    protected $description = 'Process messages from Redis and send via WebSocket';

    public function handle(): int
    {
        $this->info('Starting WebSocket Message Processor...');

        $processor = new WebSocketMessageProcessor();
        $processor->processMessages();

        return Command::SUCCESS;
    }
}
