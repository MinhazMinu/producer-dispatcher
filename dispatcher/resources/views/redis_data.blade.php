<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redis Dashboard - Agent Status & Message Queues</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #333;
            min-height: 100vh;
            padding: 20px;
        }

        .dashboard-header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            text-align: center;
        }

        .dashboard-header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 2.5em;
        }

        .last-updated {
            color: #7f8c8d;
            font-size: 1.1em;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .auto-refresh-indicator {
            display: inline-block;
            background: #27ae60;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            margin-left: 15px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        .error-message {
            background: #e74c3c;
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }

        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            transition: transform 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .stat-card.clickable {
            border: 2px solid transparent;
        }

        .stat-card.clickable:hover {
            border-color: #3498db;
        }

        .stat-value {
            font-size: 2em;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 0.9em;
        }

        .stat-available { color: #27ae60; }
        .stat-busy { color: #e74c3c; }
        .stat-occupied { color: #e74c3c; }
        .stat-break { color: #f39c12; }
        .stat-total { color: #2c3e50; }
        .stat-pending { color: #f39c12; }
        .stat-processing { color: #3498db; }

        .main-content {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
        }
        .sub-content {
            margin-top: 30px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        @media (max-width: 1200px) {
            .main-content {
                grid-template-columns: 1fr;
            }
        }

        .section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
        }

        .agent-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .agent-card {
            background: #f8f9fa;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            padding: 15px;
            transition: all 0.3s ease;
        }

        .agent-card.available {
            border-color: #27ae60;
            background: #d5f4e6;
        }

        .agent-card.occupied {
            border-color: #e74c3c;
            background: #fadbd8;
        }

        .agent-card.break {
            border-color: #f39c12;
            background: #fef9e7;
        }

        .agent-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .agent-id {
            font-weight: bold;
            font-size: 1.1em;
        }

        .status-badge {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-available {
            background: #27ae60;
            color: white;
        }

        .status-occupied {
            background: #e74c3c;
            color: white;
        }

        .status-break {
            background: #f39c12;
            color: white;
        }

        .agent-details {
            font-size: 0.9em;
            color: #555;
        }

        .agent-details div {
            margin: 5px 0;
        }

        .contact-types, .skill-types {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 8px;
        }

        .contact-type, .skill-types {

            padding: 2px 6px;
            border-radius: 10px;
            font-size: 0.7em;
        }

        .contact-type {
            background: #3498db;
            color: white;
        }
        .skill-types {
            background: #27ae60;
            color: white;
        }

        .queue-section {
            margin-bottom: 25px;
        }

        .queue-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            color: white;
            font-weight: bold;
        }

        .queue-high {
            background: #e74c3c;
        }

        .queue-medium {
            background: #f39c12;
        }

        .queue-low {
            background: #95a5a6;
        }

        .message-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .message-item {
            background: #f8f9fa;
            border: 1px solid #ecf0f1;
            border-radius: 5px;
            padding: 10px;
            margin-bottom: 8px;
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .message-details {
            font-size: 0.9em;
            color: #666;
        }

        .wait-time {
            color: #e74c3c;
            font-weight: bold;
        }

        .no-data {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 20px;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #ecf0f1;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 5px;
        }

        .progress-fill {
            height: 100%;
            background: #3498db;
            transition: width 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="dashboard-header">
    @if(session('edgecase_output'))
        <div class="section" style="background:#f8f9fa;border:2px solid #8e44ad;color:#222;margin:20px 0;padding:20px;border-radius:10px;">
            <h3 style="color:#8e44ad;">Edge Case Test Output</h3>
            <pre style="white-space:pre-wrap;font-size:1em;line-height:1.5;background:#fff;border-radius:8px;padding:12px;border:1px solid #eee;max-height:400px;overflow:auto;">{{ session('edgecase_output') }}</pre>
        </div>
    @endif
        <div class="last-updated">
            <span>🔴 Redis Dashboard</span>
            <span class="auto-refresh-indicator">
                Auto-refresh: 5s
            </span>
            <form method="POST" action="{{ route('redis.flushdb') }}" style="display:inline; margin-left:20px;">
                @csrf
                <button type="submit" onclick="return confirm('Are you sure you want to FLUSHDB? This will delete all data in Redis!');" style="background:#e74c3c;color:white;border:none;padding:8px 18px;border-radius:20px;cursor:pointer;font-weight:bold;">Flush Redis DB</button>
            </form>
            <form method="POST" action="{{ route('redis.importAgents') }}" style="display:inline; margin-left:10px;">
                @csrf
                <button type="submit" onclick="return confirm('Import sample agents data into Redis?');" style="background:#3498db;color:white;border:none;padding:8px 18px;border-radius:20px;cursor:pointer;font-weight:bold;">Import Agents Data</button>
            </form>
        </div>
    </div>

    <div class="section" style="margin-top:20px;">
        <h2>🧪 Edge Case Testing</h2>
        <form method="POST" action="{{ route('redis.runEdgeCases') }}" style="display:inline;">
            @csrf
            <button type="submit" onclick="return confirm('Run ALL edge case tests? This may modify Redis data.');" style="background:#8e44ad;color:white;border:none;padding:8px 18px;border-radius:20px;cursor:pointer;font-weight:bold;">Run All Edge Case Tests</button>
        </form>
        <div style="margin-top:15px;">
            <span style="font-weight:bold;">Run individual test case:</span>
            @for($i=1; $i<=9; $i++)
                <form method="POST" action="{{ route('redis.runEdgeCase', $i) }}" style="display:inline; margin-left:8px;">
                    @csrf
                    <button type="submit" onclick="return confirm('Run Test Case #{{ $i }}? This may modify Redis data.');" style="background:#2980b9;color:white;border:none;padding:6px 14px;border-radius:16px;cursor:pointer;font-weight:bold;">Test #{{ $i }}</button>
                </form>
            @endfor
        </div>
    </div>

    @if(isset($error))
        <div class="error-message">
            ⚠️ {{ $error }}
        </div>
    @endif

    @if(isset($systemStats) && !empty($systemStats))
        <div class="stats-overview">
            <a href="{{ route('redis.agents.status', 'total') }}" class="stat-card clickable">
                <div class="stat-value stat-total">{{ $systemStats['total_agents'] ?? 0 }}</div>
                <div class="stat-label">Total Agents</div>
            </a>
            <a href="{{ route('redis.agents.status', 'available') }}" class="stat-card clickable">
                <div class="stat-value stat-available">{{ $systemStats['available_agents'] ?? 0 }}</div>
                <div class="stat-label">Available Agents</div>
            </a>
            <a href="{{ route('redis.agents.status', 'occupied') }}" class="stat-card clickable">
                <div class="stat-value stat-occupied">{{ $systemStats['occupied_agents'] ?? 0 }}</div>
                <div class="stat-label">Occupied Agents</div>
            </a>
            <a href="{{ route('redis.agents.status', 'break') }}" class="stat-card clickable">
                <div class="stat-value stat-break">{{ $systemStats['break_agents'] ?? 0 }}</div>
                <div class="stat-label">In Break</div>
            </a>
            <div class="stat-card">
                <div class="stat-value stat-pending">{{ $systemStats['total_pending_messages'] ?? 0 }}</div>
                <div class="stat-label">Pending Messages</div>
            </div>
            {{-- <div class="stat-card">
                <div class="stat-value stat-processing">{{ $systemStats['messages_in_process'] ?? 0 }}</div>
                <div class="stat-label">Messages in Process</div>
            </div>
            <div class="stat-card">
                <div class="stat-value stat-pending">{{ $systemStats['active_conversations'] ?? 0 }}</div>
                <div class="stat-label">Active Conversations</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $systemStats['scope_utilization'] ?? 0 }}%</div>
                <div class="stat-label">Scope Utilization</div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: {{ $systemStats['scope_utilization'] ?? 0 }}%"></div>
                </div>
            </div> --}}
            <div class="stat-card">
                <div class="stat-value {{ ($systemStats['redis_connected'] ?? false) ? 'stat-available' : 'stat-busy' }}">
                    {{ ($systemStats['redis_connected'] ?? false) ? '✅' : '❌' }}
                </div>
                <div class="stat-label">Redis Connection</div>
            </div>
        </div>
    @endif

    {{-- <div class="main-content">
        <!-- Agents Section -->
        <div class="section">
            <h2>🤖 Agent Status ({{ count($agents ?? []) }} agents)</h2>

            @if(empty($agents))
                <div class="no-data">No agents found in Redis</div>
            @else
                <div class="agent-grid">
                    @foreach($agents as $agent)
                        <div class="agent-card {{ strtolower($agent['STATUS'] ?? 'unknown') }}">
                            <div class="agent-header">
                                <div class="agent-id">Agent {{ $agent['AGENT_ID'] ?? 'Unknown' }}</div>
                                <div class="status-badge status-{{ strtolower($agent['STATUS'] ?? 'unknown') }}">
                                    {{ $agent['STATUS'] ?? 'Unknown' }}
                                </div>
                            </div>

                            <div class="agent-details">
                                <div><strong>Scope:</strong> {{ $agent['AVAILABLE_SCOPE'] ?? 0 }}/{{ $agent['MAX_SCOPE'] ?? 0 }}</div>
                                <div><strong>Messages:</strong> {{ $agent['MESSAGE_COUNT'] ?? 0 }}</div>
                                @if(isset($agent['BUSY_DURATION']) && $agent['BUSY_DURATION'])
                                    <div><strong>Busy for:</strong> {{ $agent['BUSY_DURATION'] }}</div>
                                @endif
                                <hr>
                                <div><strong>Contact Type:</strong></div>
                                @if(isset($agent['CONTACT_TYPE']) && is_array($agent['CONTACT_TYPE']) && !empty($agent['CONTACT_TYPE']))
                                    <div class="contact-types">
                                        @foreach($agent['CONTACT_TYPE'] as $type)
                                            <span class="contact-type">{{ $type }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                <hr>
                                <div><strong>Skill:</strong></div>
                                @if(isset($agent['SKILL']) && is_array($agent['SKILL']) && !empty($agent['SKILL']))
                                    <div class="contact-types">
                                        @foreach($agent['SKILL'] as $skill)
                                            <span class="skill-types">{{ $skill }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>


    </div> --}}

    <div class="sub-content">

    <!-- Pending Messages Section -->
        <div class="section">
            <h2>📋 Pending Message Queues</h2>

            @if(empty($pendingMessages))
                <div class="no-data">No pending message data available</div>
            @else
                @foreach($pendingMessages as $queue)
                    <div class="queue-section">
                        <div class="queue-header queue-{{ $queue['priority'] }}">
                            <span>{{ $queue['label'] }}</span>
                            <span>{{ $queue['total_count'] }} messages</span>
                        </div>

                        @if($queue['total_count'] > 0)
                            <div class="message-list">
                                @foreach($queue['messages'] as $message)
                                    <div class="message-item">
                                        <div class="message-header">
                                            <span>{{ $message['conversationId'] ?? 'Unknown' }}</span>
                                            <span class="wait-time">{{ $message['wait_time'] ?? 'Unknown' }}</span>
                                        </div>
                                        <div class="message-details">
                                            <strong>Source:</strong> {{ $message['source'] ?? 'Unknown' }} |
                                            <strong>Sender:</strong> {{ $message['sender'] ?? 'Unknown' }}
                                            @if(isset($message['traceId']))
                                                <br><strong>Trace ID:</strong> {{ $message['traceId'] }}
                                            @endif
                                        </div>
                                    </div>
                                @endforeach

                                @if($queue['total_count'] > $queue['showing_count'])
                                    <div class="no-data">
                                        ... and {{ $queue['total_count'] - $queue['showing_count'] }} more messages
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="no-data">No messages in this queue</div>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>

        {{-- conversation mapping with agent  --}}
        <div class="section">
            <h2>💬 Conversation → Agent Mappings ({{ count($conversationMappings ?? []) }} active)</h2>

            @if(empty($conversationMappings))
                <div class="no-data">No active conversation mappings found</div>
            @else
                <div class="message-list" style="max-height: 400px;">
                    @foreach($conversationMappings as $mapping)
                        <div class="message-item">
                            <div class="message-header">
                                <span>🗨️ {{ $mapping['conversation_id'] }}</span>
                                <span class="status-badge status-{{ strtolower($mapping['agent_status'] ?? 'unknown') }}">
                                    Agent {{ $mapping['agent_id'] }}
                                </span>
                            </div>
                            <div class="message-details">
                                {{-- <strong>Status:</strong> {{ $mapping['agent_status'] ?? 'Unknown' }} | --}}
                                <strong>Scope:</strong> {{ $mapping['agent_available_scope'] ?? 0 }}/{{ $mapping['agent_max_scope'] ?? 0 }} |
                                <strong>Messages:</strong> {{ $mapping['message_count'] ?? 0 }}
                                <br>
                                {{-- <strong>Mapped:</strong> {{ $mapping['mapped_at'] ?? 'Unknown' }} --}}
                            </div>
                        </div>
                    @endforeach
                </div>

                @if(count($conversationMappings) > 10)
                    <div class="no-data" style="margin-top: 10px;">
                        Showing first {{ min(10, count($conversationMappings)) }} mappings
                    </div>
                @endif
            @endif
        </div>

    </div>



    <script>
        // Auto-refresh every 5 seconds
        setTimeout(function() {
            window.location.reload();
        }, 5000);

        // Update the last updated time display
        function updateTimeDisplay() {
            const now = new Date();
            const timeString = now.toLocaleString();

            // Add a visual indicator that the page is about to refresh
            const indicator = document.querySelector('.auto-refresh-indicator');
            if (indicator) {
                const timeLeft = 5 - (Math.floor(Date.now() / 1000) % 5);
                indicator.textContent = `Auto-refresh: ${timeLeft}s`;
            }
        }

        // Update time display every second
        setInterval(updateTimeDisplay, 1000);

        // Add a subtle loading animation
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.agent-card, .stat-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(20px)';
                    card.style.transition = 'all 0.5s ease';

                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                    }, 50);
                }, index * 50);
            });
        });
    </script>
</body>
</html>
