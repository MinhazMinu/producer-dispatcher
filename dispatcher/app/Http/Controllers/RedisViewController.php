<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Artisan;
use App\Enums\MessagePriority;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RedisViewController extends Controller
{
    /**
     * Run all edge case tests and show output
     */
    public function runEdgeCases(Request $request)
    {
        try {
            $output = Artisan::call('test:edge-cases');

            $result = Artisan::output();
            return redirect()->route('redis.dashboard')->with('edgecase_output', $result);
        } catch (\Exception $e) {
            return redirect()->route('redis.dashboard')->with('error', 'Edge case test failed: ' . $e->getMessage());
        }
    }

    /**
     * Run a specific edge case test by number
     */
    public function runEdgeCase(Request $request, $case)
    {
        try {
            $output = Artisan::call('test:edge-cases-single', ['case' => $case]);
            Log::info("Edge case output", ['output' => $output]);
            $result = Artisan::output();
            Log::info("Edge case output", ['result' => $result]);
            return redirect()->route('redis.dashboard')->with('edgecase_output', $result);
        } catch (\Exception $e) {
            return redirect()->route('redis.dashboard')->with('error', 'Edge case test failed: ' . $e->getMessage());
        }
    }
    /**
     * Run the redis:import-agents command
     */
    public function importAgents(Request $request)
    {
        try {
            Artisan::call('redis:import-agents');
            return redirect()->route('redis.dashboard')->with('success', 'Agents imported into Redis successfully.');
        } catch (\Exception $e) {
            return redirect()->route('redis.dashboard')->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
    /**
     * Flush the Redis DB
     */
    public function flushdb(Request $request)
    {
        try {
            //Redis::flushdb();
            return redirect()->route('redis.dashboard')->with('success', 'Redis FLUSHDB successful.');
        } catch (\Exception $e) {
            return redirect()->route('redis.dashboard')->with('error', 'Redis FLUSHDB failed: ' . $e->getMessage());
        }
    }
    public function index()
    {
        try {
            $data = [
                'agents' => $this->getAllAgents(),
                'pendingMessages' => $this->getPendingMessages(),
                'conversationMappings' => $this->getConversationMappings(),
                'systemStats' => $this->getSystemStats(),
                'lastUpdated' => now()->format('Y-m-d H:i:s')
            ];

            return view('redis_data', $data);
        } catch (\Exception $e) {
            return view('redis_data', [
                'error' => 'Failed to fetch Redis data: ' . $e->getMessage(),
                'agents' => [],
                'pendingMessages' => [],
                'conversationMappings' => [],
                'systemStats' => [],
                'lastUpdated' => now()->format('Y-m-d H:i:s')
            ]);
        }
    }

    /**
     * Show agent details by status
     */
    public function agentsByStatus(string $status)
    {
        try {
            $allAgents = $this->getAllAgents();

            $filteredAgents = array_filter($allAgents, function ($agent) use ($status) {
                switch (strtolower($status)) {
                    case 'total':
                        return true;
                    case 'available':
                        return $agent['STATUS'] === 'AVAILABLE';
                    case 'occupied':
                        return $agent['STATUS'] === 'OCCUPIED';
                    case 'break':
                        return $agent['STATUS'] === 'BREAK';
                    case 'breakrequest':
                        return $agent['STATUS'] === 'BREAK_REQUEST';
                    default:
                        return false;
                }
            });

            $data = [
                'agents' => array_values($filteredAgents),
                'statusFilter' => ucfirst($status),
                'totalCount' => count($filteredAgents),
                'systemStats' => $this->getSystemStats(),
                'lastUpdated' => now()->format('Y-m-d H:i:s')
            ];

            return view('agent_details', $data);
        } catch (\Exception $e) {
            return redirect()->route('redis.dashboard')->with('error', 'Failed to fetch agent details: ' . $e->getMessage());
        }
    }

    /**
     * Get all agents from Redis with their current status
     */
    private function getAllAgents(): array
    {
        $agents = [];
        $prefix = config('database.redis.options.prefix', '');

        // Get agent keys - looking for pattern: omnitirix_agent:*
        $agentKeys = Redis::keys('agent:*');

        foreach ($agentKeys as $key) {
            // Remove prefix to get clean key
            $cleanKey = str_replace($prefix, '', $key);
            $agentData = Redis::hGetAll($cleanKey);

            if (!empty($agentData)) {
                // Parse contact types if it's a string
                if (isset($agentData['CONTACT_TYPE']) && is_string($agentData['CONTACT_TYPE'])) {
                    $agentData['CONTACT_TYPE'] = json_decode($agentData['CONTACT_TYPE'], true) ?: [];
                }
                if (isset($agentData['SKILL']) && is_string($agentData['SKILL'])) {
                    $agentData['SKILL'] = json_decode($agentData['SKILL'], true) ?: [];
                }

                // Calculate busy duration
                if (isset($agentData['BUSYSINCE']) && $agentData['STATUS'] !== 'AVAILABLE') {
                    $busySince = Carbon::parse($agentData['BUSYSINCE']);
                    $agentData['BUSY_DURATION'] = $busySince->diffForHumans(null, true);
                } else {
                    $agentData['BUSY_DURATION'] = null;
                }

                // Get message count for this agent
                $messageCount = Redis::lLen("agent:{$agentData['AGENT_ID']}:messages");
                $agentData['MESSAGE_COUNT'] = $messageCount;

                $agents[] = $agentData;
            }
        }

        // Sort agents by ID for consistent display
        usort($agents, function ($a, $b) {
            return (int)$a['AGENT_ID'] <=> (int)$b['AGENT_ID'];
        });

        return $agents;
    }

    /**
     * Get pending messages from all priority queues
     */
    private function getPendingMessages(): array
    {
        $pendingMessages = [];

        $priorities = [
            MessagePriority::High,
            MessagePriority::Medium,
            MessagePriority::Low
        ];

        foreach ($priorities as $priority) {
            $queueKey = $priority->queueKey();
            $queueLength = Redis::lLen($queueKey);

            $messages = [];
            if ($queueLength > 0) {
                // Get first 10 messages from each queue for display
                $messageLimit = min(10, $queueLength);
                for ($i = 0; $i < $messageLimit; $i++) {
                    $messageJson = Redis::lIndex($queueKey, $i);
                    if ($messageJson) {
                        $message = json_decode($messageJson, true);
                        if ($message) {
                            // Calculate wait time
                            if (isset($message['queued_at'])) {
                                $queuedAt = Carbon::parse($message['queued_at']);
                                $message['wait_time'] = $queuedAt->diffForHumans(null, true);
                            } else {
                                $message['wait_time'] = 'Unknown';
                            }
                            $messages[] = $message;
                        }
                    }
                }
            }

            $pendingMessages[] = [
                'priority' => $priority->value,
                'label' => $priority->label(),
                'queue_key' => $queueKey,
                'total_count' => $queueLength,
                'messages' => $messages,
                'showing_count' => count($messages)
            ];
        }

        return $pendingMessages;
    }

    /**
     * Get system statistics
     */
    private function getSystemStats(): array
    {
        $agents = $this->getAllAgents();

        $availableAgents = array_filter($agents, function ($agent) {
            return $agent['STATUS'] === 'AVAILABLE';
        });

        $occupiedAgents = array_filter($agents, function ($agent) {
            return $agent['STATUS'] === 'OCCUPIED';
        });

        $breakAgents = array_filter($agents, function ($agent) {
            return $agent['STATUS'] === 'BREAK';
        });

        $breakRequestAgents = array_filter($agents, function ($agent) {
            return $agent['STATUS'] === 'BREAK_REQUEST';
        });

        $totalPendingMessages = 0;
        foreach ([MessagePriority::High, MessagePriority::Medium, MessagePriority::Low] as $priority) {
            $totalPendingMessages += Redis::lLen($priority->queueKey());
        }

        // Get total messages being processed
        $totalMessagesInProcess = 0;
        foreach ($agents as $agent) {
            $totalMessagesInProcess += $agent['MESSAGE_COUNT'] ?? 0;
        }

        // Calculate average scope utilization
        $totalMaxScope = 0;
        $totalUsedScope = 0;
        foreach ($agents as $agent) {
            $maxScope = (int)($agent['MAX_SCOPE'] ?? 0);
            $availableScope = (int)($agent['AVAILABLE_SCOPE'] ?? 0);
            $totalMaxScope += $maxScope;
            $totalUsedScope += ($maxScope - $availableScope);
        }

        $scopeUtilization = $totalMaxScope > 0 ? round(($totalUsedScope / $totalMaxScope) * 100, 1) : 0;

        // Get conversation mappings count
        $conversationMappings = $this->getConversationMappings();

        return [
            'total_agents' => count($agents),
            'available_agents' => count($availableAgents),
            'occupied_agents' => count($occupiedAgents),
            'break_agents' => count($breakAgents),
            'break_request_agents' => count($breakRequestAgents),
            'total_pending_messages' => $totalPendingMessages,
            'messages_in_process' => $totalMessagesInProcess,
            'active_conversations' => count($conversationMappings),
            'scope_utilization' => $scopeUtilization,
            'redis_connected' => $this->isRedisConnected()
        ];
    }

    /**
     * Get conversation to agent mappings
     */
    private function getConversationMappings(): array
    {
        $mappings = [];
        $prefix = config('database.redis.options.prefix', '');

        // Get conversation keys - looking for pattern: conversation:*
        $conversationKeys = Redis::keys('conversation:*');

        foreach ($conversationKeys as $key) {
            // Remove prefix to get clean key
            $cleanKey = str_replace($prefix, '', $key);
            $agentId = Redis::get($cleanKey);

            if ($agentId) {
                // Extract conversation ID from the key (remove 'conversation:' prefix)
                $conversationId = str_replace('conversation:', '', $cleanKey);

                // Get agent data for additional context
                $agentData = Redis::hGetAll("agent:{$agentId}");

                $mappings[] = [
                    'conversation_id' => $conversationId,
                    'agent_id' => $agentId,
                    'agent_status' => $agentData['STATUS'] ?? 'Unknown',
                    'agent_available_scope' => $agentData['AVAILABLE_SCOPE'] ?? 0,
                    'agent_max_scope' => $agentData['MAX_SCOPE'] ?? 0,
                    'mapped_at' => $this->getConversationMappedTime($conversationId),
                    'agent_skill' => $agentData['SKILL'] ?? [],
                    'message_count' => Redis::lLen("agent:{$agentId}:messages")
                ];
            }
        }

        // Sort by conversation ID for consistent display
        usort($mappings, function ($a, $b) {
            return strcmp($a['conversation_id'], $b['conversation_id']);
        });

        return $mappings;
    }

    /**
     * Get when a conversation was mapped (approximate from agent busy time)
     */
    private function getConversationMappedTime(string $conversationId): string
    {
        // Since we don't store mapping timestamp, we'll use agent's BUSYSINCE as approximation
        // This is not perfect but gives some temporal context
        return 'Recently'; // Placeholder - could be enhanced with actual timestamp storage
    }

    /**
     * Check Redis connection status
     */
    private function isRedisConnected(): bool
    {
        try {
            Redis::ping();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
