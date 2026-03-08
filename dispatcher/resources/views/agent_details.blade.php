<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Details - {{ $statusFilter ?? 'All' }} Agents</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .scope-bar {
            background: linear-gradient(90deg, #10b981 0%, #f59e0b 70%, #ef4444 100%);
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
            <!-- Stats Summary -->
            @if(isset($systemStats) && !empty($systemStats))
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 mb-8">
                    <a href="{{ route('redis.agents.status', 'total') }}" class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300 border-2 border-transparent hover:border-blue-300">
                        <div class="text-3xl font-bold text-gray-700 mb-2">{{ $systemStats['total_agents'] ?? 0 }}</div>
                        <div class="text-gray-500 text-sm">Total Agents</div>
                    </a>
                    <a href="{{ route('redis.agents.status', 'available') }}" class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300 border-2 border-transparent hover:border-green-300">
                        <div class="text-3xl font-bold text-green-600 mb-2">{{ $systemStats['available_agents'] ?? 0 }}</div>
                        <div class="text-gray-500 text-sm">Available</div>
                    </a>
                    <a href="{{ route('redis.agents.status', 'occupied') }}" class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300 border-2 border-transparent hover:border-red-300">
                        <div class="text-3xl font-bold text-red-600 mb-2">{{ $systemStats['occupied_agents'] ?? 0 }}</div>
                        <div class="text-gray-500 text-sm">Occupied</div>
                    </a>
                    <a href="{{ route('redis.agents.status', 'break') }}" class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300 border-2 border-transparent hover:border-orange-300">
                        <div class="text-3xl font-bold text-orange-500 mb-2">{{ $systemStats['break_agents'] ?? 0 }}</div>
                        <div class="text-gray-500 text-sm">In Break</div>
                    </a>
                    <a href="{{ route('redis.agents.status', 'breakrequest') }}" class="bg-white rounded-lg shadow p-6 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300 border-2 border-transparent hover:border-purple-300">
                        <div class="text-3xl font-bold text-purple-600 mb-2">{{ $systemStats['break_request_agents'] ?? 0 }}</div>
                        <div class="text-gray-500 text-sm">Break Request</div>
                    </a>
                </div>
            @endif

            <!-- Main Agents Section -->
            <div class="bg-white rounded-lg shadow-lg p-6">
                <div class="flex justify-between items-center mb-6">
                    <div class="flex items-center gap-3">
                        <h2 class="text-2xl font-bold text-gray-800">
                            🤖 {{ $statusFilter ?? 'All' }} Agents
                        </h2>
                        <span class="px-3 py-1 rounded-full text-sm font-medium
                            {{ strtolower($statusFilter ?? 'total') === 'total' ? 'bg-gray-100 text-gray-800' : '' }}
                            {{ strtolower($statusFilter ?? '') === 'available' ? 'bg-green-100 text-green-800' : '' }}
                            {{ strtolower($statusFilter ?? '') === 'occupied' ? 'bg-red-100 text-red-800' : '' }}
                            {{ strtolower($statusFilter ?? '') === 'break' ? 'bg-orange-100 text-orange-800' : '' }}
                            {{ strtolower($statusFilter ?? '') === 'breakrequest' ? 'bg-purple-100 text-purple-800' : '' }}">
                            {{ $totalCount ?? 0 }} agents
                        </span>
                    </div>
                    <a href="{{ route('redis.dashboard') }}" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
                        ← Back to Dashboard
                    </a>
                </div>

                @if(empty($agents))
                    <div class="text-center py-16">
                        <div class="text-gray-400 text-6xl mb-4">🤖</div>
                        <div class="text-gray-500 text-lg font-medium mb-2">No agents found</div>
                        <div class="text-gray-400">No agents found for the selected status: <strong>{{ $statusFilter ?? 'All' }}</strong></div>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                        @foreach($agents as $agent)
                            <div class="border-2 rounded-lg p-5 transition-all duration-300 hover:shadow-lg hover:-translate-y-1
                                {{ strtolower($agent['STATUS'] ?? 'unknown') === 'available' ? 'border-green-300 bg-green-50' : '' }}
                                {{ strtolower($agent['STATUS'] ?? 'unknown') === 'occupied' ? 'border-red-300 bg-red-50' : '' }}
                                {{ strtolower($agent['STATUS'] ?? 'unknown') === 'break' ? 'border-orange-300 bg-orange-50' : '' }}
                                {{ strtolower($agent['STATUS'] ?? 'unknown') === 'break_request' ? 'border-purple-300 bg-purple-50' : '' }}
                                {{ !in_array(strtolower($agent['STATUS'] ?? 'unknown'), ['available', 'occupied', 'break', 'break_request']) ? 'border-gray-300 bg-gray-50' : '' }}">

                                <!-- Agent Header -->
                                <div class="flex justify-between items-center mb-4">
                                    <div class="font-bold text-md text-gray-800">
                                        {{-- 🤖 Agent {{ $agent['AGENT_ID'] ?? 'Unknown' }} --}}
                                        {{ $agent['NAME'] ?? 'Unknown' }}
                                    </div>
                                    <span class="px-2 py-1 rounded-full text-xs font-medium uppercase
                                        {{ strtolower($agent['STATUS'] ?? 'unknown') === 'available' ? 'bg-green-500 text-white' : '' }}
                                        {{ strtolower($agent['STATUS'] ?? 'unknown') === 'occupied' ? 'bg-red-500 text-white' : '' }}
                                        {{ strtolower($agent['STATUS'] ?? 'unknown') === 'break' ? 'bg-orange-500 text-white' : '' }}
                                        {{ strtolower($agent['STATUS'] ?? 'unknown') === 'break_request' ? 'bg-purple-500 text-white' : '' }}
                                        {{ !in_array(strtolower($agent['STATUS'] ?? 'unknown'), ['available', 'occupied', 'break', 'break_request']) ? 'bg-gray-500 text-white' : '' }}">
                                        {{ $agent['STATUS'] ?? 'Unknown' }}
                                    </span>

                                </div>
                                <div>
                                    {{-- add BUSYSINCE --}}
                                    @if(isset($agent['BUSYSINCE']) && $agent['BUSYSINCE'])
                                        <div class="text-xs text-gray-500 mb-2">BusySince: {{ $agent['BUSYSINCE'] }}</div>
                                    @endif
                                </div>

                                <!-- Agent Details -->
                                <div class="space-y-3">
                                    <!-- Scope Information -->
                                    <div>
                                        <div class="flex justify-between items-center mb-1">
                                            <span class="text-sm font-medium text-gray-600">Available Scope</span>
                                            <span class="text-sm font-medium text-gray-800">
                                                {{ $agent['AVAILABLE_SCOPE'] ?? 0 }}/{{ $agent['MAX_SCOPE'] ?? 0 }}
                                            </span>
                                        </div>
                                        @php
                                            $scopeUsed = (int)($agent['MAX_SCOPE'] ?? 0) - (int)($agent['AVAILABLE_SCOPE'] ?? 0);
                                            $scopePercentage = $agent['MAX_SCOPE'] > 0 ? ($scopeUsed / $agent['MAX_SCOPE']) * 100 : 0;
                                        @endphp
                                        <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden">
                                            <div class="scope-bar h-2 rounded-full transition-all duration-300" style="width: {{ $scopePercentage }}%"></div>
                                        </div>
                                    </div>

                                    <!-- Messages Count -->
                                    {{-- <div class="flex justify-between py-2 border-b border-gray-200">
                                        <span class="text-sm font-medium text-gray-600">Messages</span>
                                        <span class="text-sm font-medium text-gray-800">{{ $agent['MESSAGE_COUNT'] ?? 0 }}</span>
                                    </div> --}}

                                    <!-- Busy Duration -->
                                    @if(isset($agent['BUSY_DURATION']) && $agent['BUSY_DURATION'])
                                        <div class="flex justify-between py-2 border-b border-gray-200">
                                            <span class="text-sm font-medium text-gray-600">
                                                {{ $agent['STATUS'] === 'BUSY' ? 'Busy for' : 'Status for' }}
                                            </span>
                                            <span class="text-sm font-medium text-gray-800">{{ $agent['BUSY_DURATION'] }}</span>
                                        </div>
                                    @endif

                                    <!-- Contact Types -->
                                    @if(isset($agent['CONTACT_TYPE']) && is_array($agent['CONTACT_TYPE']) && !empty($agent['CONTACT_TYPE']))
                                        <div class="pt-2">
                                            <div class="text-sm font-medium text-gray-600 mb-2">Contact Types</div>
                                            <div class="flex flex-wrap gap-1">
                                                @foreach($agent['CONTACT_TYPE'] as $type)
                                                    <span class="px-2 py-1 bg-blue-500 text-white text-xs rounded-full">{{ $type }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Skills -->
                                    @if(isset($agent['SKILL']) && is_array($agent['SKILL']) && !empty($agent['SKILL']))
                                        <div class="pt-2">
                                            <div class="text-sm font-medium text-gray-600 mb-2">Skills</div>
                                            <div class="flex flex-wrap gap-1">
                                                @foreach($agent['SKILL'] as $skill)
                                                    <span class="px-2 py-1 bg-green-500 text-white text-xs rounded-full">{{ $skill }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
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
