<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Omnitrix  Dashboard - Agent Status & Message Queues</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        .auto-refresh-indicator {
            animation: pulse 2s infinite;
        }
    </style>
</head>
<body>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-7xl mx-auto">

            <!-- Header -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                @if(session('edgecase_output'))
                    <div class="bg-gray-50 border-2 border-purple-500 text-gray-800 mb-5 p-5 rounded-lg">
                        <h3 class="text-purple-600 font-semibold text-lg mb-3">🧪 Edge Case Test Output</h3>
                        <pre class="whitespace-pre-wrap text-sm leading-6 bg-white rounded-lg p-3 border border-gray-200 max-h-96 overflow-auto font-mono">{{ session('edgecase_output') }}</pre>
                    </div>
                @endif

                <div class="flex justify-between items-center">
                    <div class="flex items-center gap-3">
                        <div class="w-3 h-3 bg-red-500 rounded-full"></div>
                        <h1 class="text-3xl font-bold text-gray-800">Omnitrix Dashboard</h1>
                        <span id="auto-refresh-indicator" class="inline-block bg-green-500 text-white px-4 py-1 rounded-full text-sm font-medium auto-refresh-indicator">
                            Auto-refresh: 5s
                        </span>
                        <button id="refresh-toggle"
                                class="flex items-center justify-center w-8 h-8 bg-gray-600 hover:bg-gray-700 text-white rounded-full transition-colors"
                                title="Toggle auto-refresh">
                            <span id="refresh-icon">⏸️</span>
                        </button>
                    </div>
                    <div class="flex gap-3">
                        <form method="POST" action="{{ route('redis.flushdb') }}" class="inline">
                            @csrf
                            <button type="submit"
                                    onclick="return confirm('Are you sure you want to FLUSHDB? This will delete all data in Redis!');"
                                    class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                                🗑️ Flush Redis DB
                            </button>
                        </form>
                        <form method="POST" action="{{ route('redis.importAgents') }}" class="inline">
                            @csrf
                            <button type="submit"
                                    onclick="return confirm('Import sample agents data into Redis?');"
                                    class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                                📥 Import Agents Data
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            @if(isset($error))
                <div class="bg-red-500 text-white p-4 rounded-lg mb-6 text-center">
                    ⚠️ {{ $error }}
                </div>
            @endif

            @if(isset($systemStats) && !empty($systemStats))
                <!-- Stats Overview -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 gap-4 mb-8">
                    <a href="{{ route('redis.agents.status', 'total') }}" class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300 border-2 border-transparent hover:border-blue-300">
                        <div class="text-3xl font-bold text-gray-700 mb-2">{{ $systemStats['total_agents'] ?? 0 }}</div>
                        <div class="text-gray-500 text-sm">Total Agents</div>
                    </a>
                    <a href="{{ route('redis.agents.status', 'available') }}" class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300 border-2 border-transparent hover:border-green-300">
                        <div class="text-3xl font-bold text-green-600 mb-2">{{ $systemStats['available_agents'] ?? 0 }}</div>
                        <div class="text-gray-500 text-sm">Available Agents</div>
                    </a>
                    <a href="{{ route('redis.agents.status', 'occupied') }}" class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300 border-2 border-transparent hover:border-red-300">
                        <div class="text-3xl font-bold text-red-600 mb-2">{{ $systemStats['occupied_agents'] ?? 0 }}</div>
                        <div class="text-gray-500 text-sm">Occupied Agents</div>
                    </a>
                    <a href="{{ route('redis.agents.status', 'break') }}" class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300 border-2 border-transparent hover:border-orange-300">
                        <div class="text-3xl font-bold text-orange-500 mb-2">{{ $systemStats['break_agents'] ?? 0 }}</div>
                        <div class="text-gray-500 text-sm">In Break</div>
                    </a>
                    <a href="{{ route('redis.agents.status', 'breakrequest') }}" class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300 border-2 border-transparent hover:border-purple-300">
                        <div class="text-3xl font-bold text-purple-600 mb-2">{{ $systemStats['break_request_agents'] ?? 0 }}</div>
                        <div class="text-gray-500 text-sm">Break Request</div>
                    </a>
                    <div class="bg-white rounded-lg shadow p-6 text-center">
                        <div class="text-3xl font-bold text-yellow-600 mb-2">{{ $systemStats['total_pending_messages'] ?? 0 }}</div>
                        <div class="text-gray-500 text-sm">Pending Messages</div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6 text-center">
                        <div class="text-3xl font-bold {{ ($systemStats['redis_connected'] ?? false) ? 'text-green-600' : 'text-red-600' }} mb-2">
                            {{ ($systemStats['redis_connected'] ?? false) ? '✅' : '❌' }}
                        </div>
                        <div class="text-gray-500 text-sm">Redis Connection</div>
                    </div>
                </div>
            @endif

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Pending Messages Section -->
                <div class="bg-white rounded-lg shadow-lg p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-6 pb-3 border-b-2 border-gray-100 flex items-center gap-2">
                        📋 Pending Message Queues
                    </h2>

                    @if(empty($pendingMessages))
                        <div class="text-center text-gray-500 italic py-10">
                            No pending message data available
                        </div>
                    @else
                        <div class="space-y-6">
                            @foreach($pendingMessages as $queue)
                                <div class="border border-gray-200 rounded-lg overflow-hidden">
                                    <div class="px-4 py-3 font-semibold text-white
                                        {{ $queue['priority'] === 'high' ? 'bg-red-500' : '' }}
                                        {{ $queue['priority'] === 'medium' ? 'bg-orange-500' : '' }}
                                        {{ $queue['priority'] === 'low' ? 'bg-gray-500' : '' }}
                                        flex justify-between items-center">
                                        <span>{{ $queue['label'] }}</span>
                                        <span class="bg-white bg-opacity-20 px-2 py-1 rounded text-sm">{{ $queue['total_count'] }} messages</span>
                                    </div>

                                    @if($queue['total_count'] > 0)
                                        <div class="max-h-80 overflow-y-auto p-4 space-y-3">
                                            @foreach($queue['messages'] as $message)
                                                <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                                                    <div class="flex justify-between items-center mb-2">
                                                        <span class="font-medium text-gray-800">ConvertionID: {{ $message['conversationId'] ?? 'Unknown' }}</span>
                                                        <span class="text-red-600 font-bold text-sm">{{ $message['wait_time'] ?? 'Unknown' }}</span>
                                                    </div>
                                                    <div class="text-sm text-gray-600">
                                                        <strong>Source:</strong> {{ $message['source'] ?? 'Unknown' }} |
                                                        <strong>Sender:</strong> {{ $message['sender'] ?? 'Unknown' }} |
                                                        <strong>Message:</strong> {{ $message['message'] ?? '' }} |
                                                        <strong>ConversionType:</strong> {{ $message['conversationType'] ?? '' }} |
                                                        @if(isset($message['traceId']))
                                                            <strong>Trace ID:</strong> <code class="text-xs bg-gray-200 px-1 rounded">{{ $message['traceId'] }}</code>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach

                                            @if($queue['total_count'] > $queue['showing_count'])
                                                <div class="text-center text-gray-500 italic py-2">
                                                    ... and {{ $queue['total_count'] - $queue['showing_count'] }} more messages
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <div class="p-4 text-center text-gray-500 italic">
                                            No messages in this queue
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Conversation Mappings Section -->
                <div class="bg-white rounded-lg shadow-lg p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-6 pb-3 border-b-2 border-gray-100 flex items-center gap-2">
                        💬 Conversation → Agent Mappings
                        <span class="text-sm font-normal text-gray-500">({{ count($conversationMappings ?? []) }} active)</span>
                    </h2>

                    @if(empty($conversationMappings))
                        <div class="text-center text-gray-500 italic py-10">
                            No active conversation mappings found
                        </div>
                    @else
                        <div class="max-h-96 overflow-y-auto space-y-3">
                            @foreach($conversationMappings as $mapping)
                                <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 hover:bg-gray-100 transition-colors">
                                    <div class="flex justify-between items-center mb-2 flex-wrap gap-2">
                                        <span class="flex" ><span class="font-medium text-gray-800 flex items-center gap-2">Conversation ID :</span>{{ $mapping['conversation_id'] }}
                                        </span>

                                            <span class="px-3 py-1 rounded-full text-xs font-medium
                                                {{ strtolower($mapping['agent_status'] ?? 'unknown') === 'available' ? 'bg-green-100 text-green-800' : '' }}
                                                {{ strtolower($mapping['agent_status'] ?? 'unknown') === 'occupied' ? 'bg-red-100 text-red-800' : '' }}
                                                {{ strtolower($mapping['agent_status'] ?? 'unknown') === 'break' ? 'bg-orange-100 text-orange-800' : '' }}
                                                {{ !in_array(strtolower($mapping['agent_status'] ?? 'unknown'), ['available', 'occupied', 'break']) ? 'bg-gray-100 text-gray-800' : '' }}">
                                                Agent {{ $mapping['agent_id'] }}
                                            </span>

                                    </div>
                                    <div class="text-sm text-gray-600">
                                        <strong>Available Scope:</strong> {{ $mapping['agent_available_scope'] ?? '' }}  |  <strong>Max Scope: </strong>{{ $mapping['agent_max_scope'] ?? '' }}
                                        {{-- <strong>Messages:</strong> {{ $mapping['message_count'] ?? 0 }} --}}
                                    </div>
                                    <div>
                                    <strong class="text-sm text-gray-600">Skill:</strong>
                                    <span class=" px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                               {{ is_array($mapping['agent_skill']) ? implode(', ', $mapping['agent_skill']) : ($mapping['agent_skill'] ?? 'N/A') }} </span>

                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if(count($conversationMappings) > 10)
                            <div class="text-center text-gray-500 italic mt-4">
                                Showing first {{ min(10, count($conversationMappings)) }} mappings
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>



     <script>
        // Auto-refresh functionality
        let refreshInterval = null;
        let isAutoRefreshEnabled = true;

        // Load saved preference
        const savedPreference = localStorage.getItem('autoRefreshEnabled');
        if (savedPreference !== null) {
            isAutoRefreshEnabled = savedPreference === 'true';
        }

        function startAutoRefresh() {
            if (refreshInterval) {
                clearTimeout(refreshInterval);
            }

            refreshInterval = setTimeout(function() {
                window.location.reload();
            }, 5000);

            isAutoRefreshEnabled = true;
            updateRefreshUI();
            localStorage.setItem('autoRefreshEnabled', 'true');
        }

        function stopAutoRefresh() {
            if (refreshInterval) {
                clearTimeout(refreshInterval);
                refreshInterval = null;
            }

            isAutoRefreshEnabled = false;
            updateRefreshUI();
            localStorage.setItem('autoRefreshEnabled', 'false');
        }

        function updateRefreshUI() {
            const indicator = document.getElementById('auto-refresh-indicator');
            const icon = document.getElementById('refresh-icon');
            const button = document.getElementById('refresh-toggle');

            if (isAutoRefreshEnabled) {
                indicator.className = 'inline-block bg-green-500 text-white px-4 py-1 rounded-full text-sm font-medium auto-refresh-indicator';
                indicator.textContent = 'Auto-refresh: 5s';
                icon.textContent = '⏸️';
                button.title = 'Stop auto-refresh';
                button.className = 'flex items-center justify-center w-8 h-8 bg-red-500 hover:bg-red-700 text-white rounded-full transition-colors';
            } else {
                indicator.className = 'inline-block bg-red-500 text-white px-4 py-1 rounded-full text-sm font-medium';
                indicator.textContent = 'Auto-refresh: OFF';
                icon.textContent = '▶️';
                button.title = 'Start auto-refresh';
                button.className = 'flex items-center justify-center w-8 h-8 bg-green-600 hover:bg-green-700 text-white rounded-full transition-colors';
            }
        }

        // Initialize auto-refresh based on saved preference
        document.addEventListener('DOMContentLoaded', function() {
            updateRefreshUI();

            if (isAutoRefreshEnabled) {
                startAutoRefresh();
            }

            // Toggle button click handler
            document.getElementById('refresh-toggle').addEventListener('click', function() {
                if (isAutoRefreshEnabled) {
                    stopAutoRefresh();
                } else {
                    startAutoRefresh();
                }
            });

            // Add smooth animations on page load
            const animatedElements = document.querySelectorAll('.bg-white');
            animatedElements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                element.style.transition = 'all 0.6s ease';

                setTimeout(() => {
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
