<?php

namespace App\Services;

use App\Enums\HandlerType;
use App\Enums\MessagePriority;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Http;
use Junges\Kafka\Facades\Kafka;
use Junges\Kafka\Contracts\ConsumerMessage;
use Carbon\Carbon;

class KafkaConsumerService
{
    protected string $topic;
    protected string $consumerGroup;

    public function __construct(string $topic, ?string $consumerGroup = null)
    {
        $this->topic = $topic;
        $this->consumerGroup = $consumerGroup ?? config('kafka.consumer_group_id', 'dispatcher-group');

        // Log::info("KafkaConsumerService initialized", [
        //     'topic' => $this->topic,
        //     'consumer_group' => $this->consumerGroup
        // ]);
    }

    /**
     * Start consuming messages from the topic
     */
    public function consume(): void
    {
        try {
            Log::info("Starting Kafka consumer", [
                'topic' => $this->topic,
                'consumer_group' => $this->consumerGroup
            ]);

            Kafka::consumer([
                $this->topic
            ])
                ->withConsumerGroupId($this->consumerGroup)
                ->withAutoCommit()
                ->withHandler(function (ConsumerMessage $message) {
                    return $this->handleMessage($message);
                })
                ->build()
                ->consume();
        } catch (\Exception $e) {
            Log::error("Error in Kafka consumer", [
                'topic' => $this->topic,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Sleep before retrying to avoid rapid failure loops
            sleep(config('kafka.sleep_on_error', 5));
        }
    }

    /**
     * Handle incoming messages
     */
    protected function handleMessage(ConsumerMessage $message): void
    {
        try {
            $this->logReceivedMessage($message);

            $data = $this->decodeMessageBody($message);
            if (!$data) {
                return;
            }

            if (!$this->validateRequiredFields($data, $message->getTopicName())) {
                return;
            }

            $agentId = $this->handleConversationTypeLogic($data);
            if ($agentId === null) {
                return;
            }

            $this->processValidatedMessage($data, $agentId);
        } catch (\Exception $e) {
            Log::error("Error processing Kafka message", [
                'topic' => $this->topic,
                'error' => $e->getMessage(),
                'message_body' => $message->getBody() ?? 'N/A',
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Log the received message details
     */
    protected function logReceivedMessage(ConsumerMessage $message): void
    {
        Log::info("Kafka message received", [
            'topic' => $message->getTopicName(),
            'partition' => $message->getPartition(),
            'offset' => $message->getOffset(),
            'headers' => $message->getHeaders(),
            'body' => $message->getBody(),
            'timestamp' => now()->toISOString(),
            'consumer_group' => $this->consumerGroup
        ]);
    }

    /**
     * Decode message body from JSON
     */
    protected function decodeMessageBody(ConsumerMessage $message): ?array
    {
        $messageBody = $message->getBody();
        $data = is_string($messageBody) ? json_decode($messageBody, true) : $messageBody;

        if (!$data) {
            Log::error("Failed to decode message body", [
                'topic' => $message->getTopicName(),
                'body' => $messageBody
            ]);
            return null;
        }

        // Check if data is nested under 'data' key and extract it
        if (isset($data['data']) && is_array($data['data'])) {
            return $data['data'];
        }

        return $data;
    }
    /**
     * Validate required fields in the message data
     */
    protected function validateRequiredFields(array $data, string $topic): bool
    {
        $requiredFields = ['source', 'conversationId', 'conversationType', 'traceId', 'sender', 'timestamp'];

        foreach ($requiredFields as $field) {
            if (!isset($data[$field])) {
                Log::error("Missing required field: {$field}", [
                    'topic' => $topic,
                    'data' => $data
                ]);
                return false;
            }
        }

        return true;
    }

    /**
     * Handle conversation type logic and return agent ID
     */
    protected function handleConversationTypeLogic(array $data): ?int
    {
        $conversationId = $data['conversationId'];
        $conversationType = $data['conversationType'];

        if ($conversationType === 'new') {
            return $this->handleNewConversation($conversationId, $data['traceId']);
        } elseif ($conversationType === 'old') {
            return $this->handleExistingConversation($conversationId, $data['traceId'], $data);
        } else {
            Log::warning("Unknown conversation type", [
                'conversationType' => $conversationType,
                'conversationId' => $conversationId,
                'traceId' => $data['traceId']
            ]);
            return null;
        }
    }

    /**
     * Handle new conversation logic
     */
    protected function handleNewConversation(string $conversationId, string $traceId): int
    {
        // For new conversations, agent assignment will be handled in processValidatedMessage
        // Return a placeholder value that indicates new conversation
        Log::info("New conversation detected - agent assignment pending", [
            'conversationId' => $conversationId,
            'traceId' => $traceId
        ]);

        return -1; // Placeholder to indicate new conversation processing needed
    }

    /**
     * Handle existing conversation logic
     */
    protected function handleExistingConversation(string $conversationId, string $traceId, $data = null): ?int
    {
        // For old conversations, fetch agent ID from Redis
        $agentId = Redis::get("conversation:{$conversationId}");

        if ($agentId) {
            Log::info("Retrieved agent for existing conversation", [
                'conversationId' => $conversationId,
                'agentId' => $agentId,
                'traceId' => $traceId,
                'redis_key' => "conversation:{$conversationId}"
            ]);
            return (int) $agentId;
        } else {
            Log::warning("No agent found for conversation queue message for later", [
                'conversationId' => $conversationId,
                'traceId' => $traceId,
                'redis_key' => "conversation:{$conversationId}"
            ]);
            if ($data !== null) {

                $this->queueMessageForLater($data);
            }

            return null;
        }
    }
    protected function handleExistingConversationFromQueue(string $conversationId, string $traceId)
    {
        // For old conversations, fetch agent ID from Redis
        $agentId = Redis::get("conversation:{$conversationId}");

        if ($agentId) {
            Log::info("Retrieved agent for existing conversation from queue", [
                'conversationId' => $conversationId,
                'agentId' => $agentId,
                'traceId' => $traceId,
                'redis_key' => "conversation:{$conversationId}"
            ]);
            return (int) $agentId;
        } else {


            return null;
        }
    }
    // protected function pushToRedis(array $message): void
    // {
    //     try {
    //     } catch (\Exception $e) {
    //         Log::error("Failed to push message to Redis", [
    //             'error' => $e->getMessage()
    //         ]);
    //     }
    // }
    protected function getPlatform(array $headers): string
    {
        return $headers['platform'] ?? 'unknown';
    }

    /**
     * Process the validated message with agent assignment
     */
    protected function processValidatedMessage(array $data, ?int $agentId): void
    {
        try {
            Log::info("Processing validated message", [
                'conversationId' => $data['conversationId'],
                'conversationType' => $data['conversationType'],
                'agentId' => $agentId,
                'traceId' => $data['traceId'],
                'sender' => $data['sender'],
                'source' => $data['source']
            ]);

            // Get message source and weight
            $source = $data['source'];
            $handlerType = $this->getHandlerTypeFromSource($source);

            if (!$handlerType) {
                Log::error("Unknown message source type", [
                    'source' => $source,
                    'conversationId' => $data['conversationId']
                ]);
                return;
            }

            $messageWeight = $handlerType->weight();

            // For new conversations, find and assign an available agent
            if ($data['conversationType'] === 'new' || $agentId === -1) {
                $assignedAgent = $this->findAndAssignAgent($source, $messageWeight, $data);

                if (!$assignedAgent) {
                    // No agents available - queue the message
                    $this->queueMessageForLater($data);
                    return;
                }

                $agentId = $assignedAgent['AGENT_ID'];

                // Update conversation-agent mapping in Redis
                Redis::set("conversation:{$data['conversationId']}", $agentId);
            } else {
                // For existing conversations, just store the message
                Log::info("Existing conversation - using assigned agent", [
                    'conversationId' => $data['conversationId'],
                    'agentId' => $agentId
                ]);
            }

            // Only store message if we have a valid agent ID
            if ($agentId !== null && $agentId !== -1) {
                // Store message in agent's queue
                $this->storeMessageForAgent($agentId, $data);
            } else {
                Log::warning("Cannot store message - no valid agent ID", [
                    'conversationId' => $data['conversationId'],
                    'agentId' => $agentId
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Error in processValidatedMessage", [
                'error' => $e->getMessage(),
                'data' => $data,
                'agentId' => $agentId,
                'trace' => $e->getTraceAsString()
            ]);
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

    /**
     * Find and assign the best available agent
     */
    protected function findAndAssignAgent(string $source, int $messageWeight, array $messageData): ?array
    {
        try {
            // Get all agents from Redis
            $agents = $this->getAllAgents();

            // log all agents

            Log::info("All agents fetched from Redis", [
                'total_agents' => count($agents),
                'agents' => $agents
            ]);

            if (empty($agents)) {
                Log::warning("No agents found in Redis");
                return null;
            }

            // Filter feasible agents
            $feasibleAgents = $this->filterFeasibleAgents($agents, $source, $messageWeight);

            if (empty($feasibleAgents)) {
                Log::warning("No feasible agents found", [
                    'source' => $source,
                    'messageWeight' => $messageWeight,
                    'conversationId' => $messageData['conversationId']
                ]);
                return null;
            }

            // Select agent who has been free the longest
            $selectedAgent = $this->selectAgentByLongestFree($feasibleAgents);

            // Update agent data
            $this->updateAgentAssignment($selectedAgent, $source, $messageWeight);

            Log::info("Agent assigned successfully", [
                'agentId' => $selectedAgent['AGENT_ID'],
                'source' => $source,
                'messageWeight' => $messageWeight,
                'conversationId' => $messageData['conversationId'],
                'newAvailableScope' => $selectedAgent['AVAILABLE_SCOPE'] - $messageWeight
            ]);

            return $selectedAgent;
        } catch (\Exception $e) {
            Log::error("Error in findAndAssignAgent", [
                'error' => $e->getMessage(),
                'source' => $source,
                'messageWeight' => $messageWeight,
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Get all agents from Redis
     */
    protected function getAllAgents(): array
    {
        $agents = [];
        $prefix = config('database.redis.options.prefix', '');

        // Get agent keys pattern - Laravel Redis facade handles prefix automatically
        $agentKeys = Redis::keys('agent:*');

        foreach ($agentKeys as $key) {
            // Remove prefix to get the clean key for hGetAll
            $cleanKey = str_replace($prefix, '', $key);
            $agentData = Redis::hGetAll($cleanKey);

            if (!empty($agentData)) {
                // Decode JSON fields
                $agentData['CONTACT_TYPE'] = json_decode($agentData['CONTACT_TYPE'] ?? '[]', true);
                $agentData['SKILL'] = json_decode($agentData['SKILL'] ?? '[]', true);
                $agents[] = $agentData;
            }
        }

        return $agents;
    }

    /**
     * Filter agents based on feasibility criteria
     */
    protected function filterFeasibleAgents(array $agents, string $source, int $messageWeight): array
    {
        $feasibleAgents = [];

        foreach ($agents as $agent) {
            // Check if agent is available
            if ($agent['STATUS'] !== 'AVAILABLE') {
                continue;
            }

            // Check if agent has the required skill
            if (!in_array($source, $agent['SKILL'])) {
                continue;
            }

            // Check if agent has enough available scope
            if ((int)$agent['AVAILABLE_SCOPE'] < $messageWeight) {
                continue;
            }

            $feasibleAgents[] = $agent;
        }

        return $feasibleAgents;
    }

    /**
     * Select agent who has been free the longest
     */
    protected function selectAgentByLongestFree(array $feasibleAgents): array
    {
        $selectedAgent = null;
        $oldestBusySince = null;

        foreach ($feasibleAgents as $agent) {
            $busySince = Carbon::parse($agent['BUSYSINCE']);

            if ($oldestBusySince === null || $busySince->lt($oldestBusySince)) {
                $oldestBusySince = $busySince;
                $selectedAgent = $agent;
            }

            Log::info("Evaluating agent for selection", [
                'agentId' => $agent['AGENT_ID'],
                'BUSYSINCE' => $agent['BUSYSINCE'],
                'currentOldest' => $oldestBusySince ? $oldestBusySince->toDateTimeString() : 'N/A'
            ]);
        }

        Log::info("Selected agent", [
            'agentId' => $selectedAgent['AGENT_ID'],
            'BUSYSINCE' => $selectedAgent['BUSYSINCE']
        ]);

        return $selectedAgent;
    }

    /**
     * Update agent assignment in Redis
     */
    protected function updateAgentAssignment(array $agent, string $source, int $messageWeight): void
    {
        $agentId = $agent['AGENT_ID'];
        $newAvailableScope = (int)$agent['AVAILABLE_SCOPE'] - $messageWeight;

        // Update available scope
        Redis::hSet("agent:{$agentId}", 'AVAILABLE_SCOPE', $newAvailableScope);

        // Update status if scope reaches 0
        if ($newAvailableScope <= 0) {
            Redis::hSet("agent:{$agentId}", 'STATUS', 'OCCUPIED');
        }

        // Update contact types (add current source if not already present)
        $currentContactTypes = $agent['CONTACT_TYPE'];
        if (!in_array($source, $currentContactTypes)) {
            $currentContactTypes[] = $source;
            Redis::hSet("agent:{$agentId}", 'CONTACT_TYPE', json_encode($currentContactTypes));
        }

        // Update BUSYSINCE to current timestamp
        Redis::hSet("agent:{$agentId}", 'BUSYSINCE', now()->format('Y-m-d H:i:s'));

        Log::info("Agent data updated", [
            'agentId' => $agentId,
            'newAvailableScope' => $newAvailableScope,
            'newStatus' => $newAvailableScope <= 0 ? 'OCCUPIED' : $agent['STATUS'],
            'contactTypes' => $currentContactTypes,
            'source' => $source
        ]);
    }

    /**
     * Store message for assigned agent
     */
    protected function storeMessageForAgent(string|int $agentId, array $messageData): void
    {
        // $messageJson = json_encode($messageData);
        // $listKey = "agent:{$agentId}:messages";

        // Redis::rPush($listKey, $messageJson);

        // Log::info("Message stored for agent", [
        //     'agentId' => $agentId,
        //     'listKey' => $listKey,
        //     'conversationId' => $messageData['conversationId'],
        //     'source' => $messageData['source']
        // ]);

        // Notify agent endpoint about new message
        $this->notifyAgentEndpoint($agentId, $messageData);
    }

    /**
     * Notify agent endpoint about new message
     */
    protected function notifyAgentEndpoint(string|int $agentId, array $messageData): void
    {
        // Log::info("Notifying agent endpoint", [
        //     'agentId' => $agentId,
        //     "messageData" => $messageData
        // ]);
        try {
            $endpoint = config('services.agent.endpoint');
            $timeout = config('services.agent.timeout', 30);

            // Check if testing endpoint should be used
            if (config('services.agent.testing_endpoint', false)) {
                $endpoint = config('services.agent.testing_endpoint_url');
            }

            $payload = [
                'source' => $messageData['source'],
                'agentId' => $agentId,
                'availableScope' => Redis::hGet("agent:{$agentId}", 'AVAILABLE_SCOPE'),
                'maxScope' => Redis::hGet("agent:{$agentId}", 'MAX_SCOPE'),
                'messageData' => $messageData
            ];



            $response = Http::timeout($timeout)->post($endpoint, $payload);

            Log::info("endpoint", [$endpoint]);
            Log::info("payload", $payload);

            if ($response->successful()) {
                Log::info("Agent notified successfully", [
                    'agentId' => $agentId,
                    'endpoint' => $endpoint,
                    'conversationId' => $messageData['conversationId'],
                    'source' => $messageData['source'],
                    'response_status' => $response->status()
                ]);
            } else {
                Log::warning("Failed to notify agent endpoint", [
                    'agentId' => $agentId,
                    'endpoint' => $endpoint,
                    'conversationId' => $messageData['conversationId'],
                    'source' => $messageData['source'],
                    'messageData' => $messageData,
                    'response_status' => $response->status(),
                    'response_body' => $response->body()
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Error notifying agent endpoint", [
                'agentId' => $agentId,
                'conversationId' => $messageData['conversationId'] ?? 'N/A',
                'source' => $messageData['source'] ?? 'N/A',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Queue message when no agents are available
     */
    protected function queueMessageForLater(array $messageData): void
    {
        $source = $messageData['source'];
        $priority = MessagePriority::fromSource($source);
        $queueKey = $priority->queueKey();

        // Add priority and timestamp to message data for tracking
        $messageData['priority'] = $priority->value;
        $messageData['queued_at'] = now()->toISOString();

        $messageJson = json_encode($messageData);
        Redis::rPush($queueKey, $messageJson);

        Log::warning("Message queued with priority - no agents available", [
            'conversationId' => $messageData['conversationId'],
            'source' => $messageData['source'],
            'priority' => $priority->value,
            'queueKey' => $queueKey,
            'queueLength' => Redis::lLen($queueKey)
        ]);
    }



    /**
     * Get topic name
     */
    public function getTopic(): string
    {
        return $this->topic;
    }

    /**
     * Get consumer group
     */
    public function getConsumerGroup(): string
    {
        return $this->consumerGroup;
    }
}
