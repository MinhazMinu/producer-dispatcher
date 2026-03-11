<?php

namespace App\Console\Commands;

use App\Services\KafkaConsumerService;
use App\Enums\MessagePriority;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class ProcessPendingMessages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kafka:process-pending';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process pending messages when agents become available';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // $this->info('Processing pending messages by priority...');

        $processedCount = 0;
        $totalMessages = $this->getTotalPendingMessages();

        if ($totalMessages == 0) {
            // $this->info('No pending messages to process.');
            return;
        }

        // $this->info("Found {$totalMessages} pending messages across all priority queues");

        // Process queues in priority order: High -> Medium -> Low
        $priorities = [
            MessagePriority::High,
            MessagePriority::Medium,
            MessagePriority::Low
        ];

        foreach ($priorities as $priority) {
            $queueKey = $priority->queueKey();
            $queueLength = Redis::lLen($queueKey);

            if ($queueLength > 0) {
                $this->info("\n Processing {$priority->label()} queue ({$queueLength} messages)");
                $processed = $this->processQueue($queueKey, $priority);
                $processedCount += $processed;

                // If we couldn't process any messages from this priority queue,
                // likely no agents available for any remaining messages
                if ($processed == 0) {
                    $this->warn("No agents available for {$priority->label()} messages, skipping lower priority queues");
                    break;
                }
            }
        }

        $remainingMessages = $this->getTotalPendingMessages();

        $this->info("\n Processing Summary:");
        $this->info("- Total Processed: {$processedCount} messages");
        $this->info("- Remaining: {$remainingMessages} messages");

        if ($remainingMessages > 0) {
            $this->showRemainingMessages();
        }
    }

    /**
     * Process a specific priority queue
     */
    private function processQueue(string $queueKey, MessagePriority $priority): int
    {
        $processedCount = 0;
        $maxAttempts = Redis::lLen($queueKey); // Prevent infinite loops

        while (Redis::lLen($queueKey) > 0 && $maxAttempts > 0) {
            $maxAttempts--;

            // Try to find a message that can be processed by available agents
            $messageFound = $this->findAndProcessMatchingMessage($queueKey, $priority);

            if ($messageFound) {
                $processedCount++;
            } else {
                // No agents available for any messages in this queue
                $this->warn("  ⚠️  No agents available for any {$priority->label()} messages");
                break;
            }
        }

        return $processedCount;
    }

    /**
     * Find and process the first message in queue that matches available agent skills
     */
    private function findAndProcessMatchingMessage(string $queueKey, MessagePriority $priority): bool
    {
        $queueLength = Redis::lLen($queueKey);

        // Check each message in the queue to find one that can be processed
        for ($index = 0; $index < $queueLength; $index++) {
            $messageJson = Redis::lIndex($queueKey, $index);

            if (!$messageJson) {
                continue;
            }

            $messageData = json_decode($messageJson, true);

            if (!$messageData) {
                // Remove invalid message
                $this->removeMessageAtIndex($queueKey, $index);
                return false;
            }

            // Try to assign an agent for this specific message
            $source = $messageData['source'];
            $handlerType = $this->getHandlerTypeFromSource($source);

            if (!$handlerType) {
                Log::error('Unknown source type in pending message', ['source' => $source]);
                $this->removeMessageAtIndex($queueKey, $index);
                continue;
            }

            $messageWeight = $handlerType->weight();

            // if $messageData['conversationType'] == 'new'

            if ($messageData['conversationType'] == 'new') {

                // Check if any agent can handle this message
                if ($this->canAnyAgentHandle($source, $messageWeight)) {
                    // Process this message (remove from queue and assign)
                    $this->removeMessageAtIndex($queueKey, $index);
                    $this->processSpecificMessage($messageData, $source, $messageWeight, $priority);
                    return true;
                }
            } elseif ($messageData['conversationType'] == 'old') {

                // For old conversations, check if we have an assigned agent
                $conversationId = $messageData['conversationId'];
                $assignedAgentId = Redis::get("conversation:{$conversationId}");

                if ($assignedAgentId) {
                    // We have an assigned agent, process the message
                    $this->removeMessageAtIndex($queueKey, $index);
                    $this->processSpecificMessage($messageData, $source, $messageWeight, $priority);
                    return true;
                } else {
                    // No assigned agent yet, skip this message for now
                    continue;
                }
            }
        }

        // No messages in this queue can be processed right now
        return false;
    }

    /**
     * Remove message at specific index from queue
     */
    private function removeMessageAtIndex(string $queueKey, int $index): void
    {
        // Get the message at the index
        $messageJson = Redis::lIndex($queueKey, $index);

        if ($messageJson) {
            // Use LREM to remove the specific message
            Redis::lRem($queueKey, 1, $messageJson);
        }
    }

    /**
     * Check if any agent can handle this message type and weight
     */
    private function canAnyAgentHandle(string $source, int $messageWeight): bool
    {
        $consumerService = new KafkaConsumerService('temp');
        $reflection = new \ReflectionClass($consumerService);

        // Get all agents
        $getAllAgentsMethod = $reflection->getMethod('getAllAgents');
        $getAllAgentsMethod->setAccessible(true);
        $agents = $getAllAgentsMethod->invoke($consumerService);

        // Filter feasible agents
        $filterMethod = $reflection->getMethod('filterFeasibleAgents');
        $filterMethod->setAccessible(true);
        $feasibleAgents = $filterMethod->invoke($consumerService, $agents, $source, $messageWeight);

        return count($feasibleAgents) > 0;
    }

    /**
     * Process a specific message that we know can be handled
     */
    // private function processSpecificMessage(array $messageData, string $source, int $messageWeight, MessagePriority $priority): void
    // {
    //     if ($messageData['conversationType'] == 'new') {

    //         $consumerService = new KafkaConsumerService('temp');
    //         $reflection = new \ReflectionClass($consumerService);

    //         $findAndAssignMethod = $reflection->getMethod('findAndAssignAgent');
    //         $findAndAssignMethod->setAccessible(true);

    //         $assignedAgent = $findAndAssignMethod->invoke($consumerService, $source, $messageWeight, $messageData);

    //         if ($assignedAgent) {
    //             $agentId = $assignedAgent['AGENT_ID'];

    //             // Update conversation-agent mapping
    //             Redis::set("conversation:{$messageData['conversationId']}", $agentId);

    //             // Store message for agent
    //             $storeMessageMethod = $reflection->getMethod('storeMessageForAgent');
    //             $storeMessageMethod->setAccessible(true);
    //             $storeMessageMethod->invoke($consumerService, $agentId, $messageData);

    //             $queuedAt = $messageData['queued_at'] ?? 'unknown';
    //             $waitTime = $queuedAt !== 'unknown' ?
    //                 now()->diffInSeconds(\Carbon\Carbon::parse($queuedAt)) . 's' : 'unknown';

    //             $this->info("  ✅ {$messageData['conversationId']} ({$source}) → Agent {$agentId} (waited: {$waitTime})");

    //             Log::info('Pending message processed successfully', [
    //                 'conversationId' => $messageData['conversationId'],
    //                 'agentId' => $agentId,
    //                 'source' => $source,
    //                 'priority' => $priority->value,
    //                 'waitTime' => $waitTime
    //             ]);
    //         }
    //     }
    //     if ($messageData['conversationType'] == 'old') {
    //         $consumerServiceOld = new KafkaConsumerService('temp');
    //         $reflectionOld = new \ReflectionClass($consumerServiceOld);

    //         $handleExistingConversationFromQueue = $reflectionOld->getMethod('handleExistingConversationFromQueue');
    //         $handleExistingConversationFromQueue->setAccessible(true);

    //         $assignedAgent = $handleExistingConversationFromQueue->invoke($consumerServiceOld, $messageData['conversationId'], $messageData['traceId']);

    //         if ($assignedAgent !== null && $assignedAgent !== -1) {

    //             $storeMessageForAgent = $reflection->getMethod('storeMessageForAgent');
    //             $storeMessageForAgent->setAccessible(true);

    //             $assignedAgent = $storeMessageForAgent->invoke($consumerServiceOld, $assignedAgent, $messageData);
    //         }
    //     }
    // }


    private function processSpecificMessage(array $messageData, string $source, int $messageWeight, MessagePriority $priority): void
    {
        $consumerService = new KafkaConsumerService('temp');
        $reflection = new \ReflectionClass($consumerService);

        if ($messageData['conversationType'] == 'new') {
            $findAndAssignMethod = $reflection->getMethod('findAndAssignAgent');
            $findAndAssignMethod->setAccessible(true);

            $assignedAgent = $findAndAssignMethod->invoke($consumerService, $source, $messageWeight, $messageData);

            if ($assignedAgent) {
                $agentId = $assignedAgent['AGENT_ID'];

                // Update conversation-agent mapping
                Redis::set("conversation:{$messageData['conversationId']}", $agentId);

                // Store message for agent
                $storeMessageMethod = $reflection->getMethod('storeMessageForAgent');
                $storeMessageMethod->setAccessible(true);
                $storeMessageMethod->invoke($consumerService, $agentId, $messageData);

                $queuedAt = $messageData['queued_at'] ?? 'unknown';
                $waitTime = $queuedAt !== 'unknown' ?
                    now()->diffInSeconds(\Carbon\Carbon::parse($queuedAt)) . 's' : 'unknown';

                $this->info("  ✅ {$messageData['conversationId']} ({$source}) → Agent {$agentId} (waited: {$waitTime})");

                Log::info('Pending message processed successfully', [
                    'conversationId' => $messageData['conversationId'],
                    'agentId' => $agentId,
                    'source' => $source,
                    'priority' => $priority->value,
                    'waitTime' => $waitTime
                ]);
            } else {
                Log::warning('Failed to assign agent for new conversation', [
                    'conversationId' => $messageData['conversationId'],
                    'source' => $source,
                    'priority' => $priority->value
                ]);
            }
        } elseif ($messageData['conversationType'] == 'old') {
            $handleExistingConversationFromQueue = $reflection->getMethod('handleExistingConversationFromQueue');
            $handleExistingConversationFromQueue->setAccessible(true);

            $assignedAgent = $handleExistingConversationFromQueue->invoke($consumerService, $messageData['conversationId'], $messageData['traceId']);

            if ($assignedAgent !== null && $assignedAgent !== -1) {
                $storeMessageForAgent = $reflection->getMethod('storeMessageForAgent');
                $storeMessageForAgent->setAccessible(true);

                $result = $storeMessageForAgent->invoke($consumerService, $assignedAgent, $messageData);

                $queuedAt = $messageData['queued_at'] ?? 'unknown';
                $waitTime = $queuedAt !== 'unknown' ?
                    now()->diffInSeconds(\Carbon\Carbon::parse($queuedAt)) . 's' : 'unknown';

                $this->info("  ✅ {$messageData['conversationId']} ({$source}) → Agent {$assignedAgent} (waited: {$waitTime})");

                Log::info('Pending message processed successfully for existing conversation', [
                    'conversationId' => $messageData['conversationId'],
                    'agentId' => $assignedAgent,
                    'source' => $source,
                    'priority' => $priority->value,
                    'waitTime' => $waitTime
                ]);
            } else {
                Log::warning('Failed to handle existing conversation from queue', [
                    'conversationId' => $messageData['conversationId'],
                    'source' => $source,
                    'priority' => $priority->value
                ]);
            }
        }
    }

    /**
     * Get total pending messages across all queues
     */
    private function getTotalPendingMessages(): int
    {
        $total = 0;
        $priorities = [MessagePriority::High, MessagePriority::Medium, MessagePriority::Low];

        foreach ($priorities as $priority) {
            $total += Redis::lLen($priority->queueKey());
        }

        return $total;
    }

    /**
     * Show remaining messages by priority
     */
    private function showRemainingMessages(): void
    {
        $this->warn("\n📝 Remaining Messages by Priority:");

        $priorities = [MessagePriority::High, MessagePriority::Medium, MessagePriority::Low];

        foreach ($priorities as $priority) {
            $queueLength = Redis::lLen($priority->queueKey());
            if ($queueLength > 0) {
                $this->line("  {$priority->label()}: {$queueLength} messages");

                // Show first few messages
                for ($i = 0; $i < min(2, $queueLength); $i++) {
                    $messageJson = Redis::lIndex($priority->queueKey(), $i);
                    if ($messageJson) {
                        $message = json_decode($messageJson, true);
                        $queuedAt = $message['queued_at'] ?? 'unknown';
                        $waitTime = $queuedAt !== 'unknown' ?
                            now()->diffInSeconds(\Carbon\Carbon::parse($queuedAt)) . 's' : 'unknown';
                        $this->line("    - {$message['conversationId']} ({$message['source']}, waiting: {$waitTime})");
                    }
                }

                if ($queueLength > 2) {
                    $this->line("    ... and " . ($queueLength - 2) . " more");
                }
            }
        }
    }

    /**
     * Get HandlerType enum from source string
     */
    protected function getHandlerTypeFromSource(string $source): ?\App\Enums\HandlerType
    {
        return match (strtolower($source)) {
            'facebook_page' => \App\Enums\HandlerType::FacebookPage,
            'facebook_messenger' => \App\Enums\HandlerType::FacebookMessenger,
            'whatsapp' => \App\Enums\HandlerType::WhatsApp,
            'webchat' => \App\Enums\HandlerType::Webchat,
            'corporate_app' => \App\Enums\HandlerType::CorporateApp,
            'instagram' => \App\Enums\HandlerType::Instagram,
            'instagram_message' => \App\Enums\HandlerType::InstagramMessage,
            'email' => \App\Enums\HandlerType::Email,
            'unknown_source' => \App\Enums\HandlerType::UnknownSource,
            default => null,
        };
    }
}
