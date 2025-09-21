<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Details - {{ $statusFilter ?? 'All' }} Agents</title>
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

        .back-button {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            margin-bottom: 15px;
            transition: background 0.3s ease;
        }

        .back-button:hover {
            background: #2980b9;
        }

        .last-updated {
            color: #7f8c8d;
            font-size: 1.1em;
        }

        .filter-info {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .filter-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            margin-right: 10px;
        }

        .filter-total { background: #ecf0f1; color: #2c3e50; }
        .filter-available { background: #d5f4e6; color: #27ae60; }
        .filter-occupied { background: #fadbd8; color: #e74c3c; }
        .filter-break { background: #fef9e7; color: #f39c12; }

        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .summary-value {
            font-size: 1.8em;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .summary-label {
            color: #7f8c8d;
            font-size: 0.9em;
        }

        .agents-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .section-title {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
            font-size: 1.5em;
        }

        .agent-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .agent-card {
            background: #f8f9fa;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            padding: 20px;
            transition: all 0.3s ease;
            max-width: 300px;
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
            margin-bottom: 15px;
        }

        .agent-id {
            font-weight: bold;
            font-size: 1.2em;
            color: #2c3e50;
        }

        .status-badge {
            padding: 5px 10px;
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
            font-size: 0.95em;
            color: #555;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
            padding: 5px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-label {
            font-weight: 600;
            color: #2c3e50;
        }

        .detail-value {
            color: #34495e;
        }

        .contact-types, .skill-types {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 10px;
        }

        .contact-type, .skill-type {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.75em;
            font-weight: 500;
        }

        .contact-type {
            background: #3498db;
            color: white;
        }

        .skill-type {
            background: #27ae60;
            color: white;
        }

        .scope-bar {
            width: 100%;
            height: 10px;
            background: #ecf0f1;
            border-radius: 5px;
            overflow: hidden;
            margin-top: 5px;
        }

        .scope-fill {
            height: 100%;
            background: linear-gradient(90deg, #27ae60 0%, #f39c12 70%, #e74c3c 100%);
            transition: width 0.3s ease;
        }

        .no-agents {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 40px;
            font-size: 1.1em;
        }

        .refresh-button {
            background: #27ae60;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9em;
            transition: background 0.3s ease;
        }

        .refresh-button:hover {
            background: #219a52;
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
        .header-with-back {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
</head>
<body>
    {{-- <div class="dashboard-header">
        <a href="{{ route('redis.dashboard') }}" class="back-button">← Back to Dashboard</a>
        <h1>👥 Agent Details</h1>
        <div class="last-updated">
            Last Updated: {{ $lastUpdated }}
            <button class="refresh-button" onclick="window.location.reload()">🔄 Refresh</button>
        </div>
    </div>

    <div class="filter-info">
        <span class="filter-badge filter-{{ strtolower($statusFilter ?? 'total') }}">
            {{ $statusFilter ?? 'All' }} Agents
        </span>
        <span>Showing {{ $totalCount ?? 0 }} agent(s)</span>
    </div> --}}

    @if(isset($systemStats) && !empty($systemStats))
        <div class="stats-summary">
             <a href="{{ route('redis.agents.status', 'total') }}" class="stat-card clickable">
                            <div class="summary-value" style="color: #2c3e50;">{{ $systemStats['total_agents'] ?? 0 }}</div>
                <div class="summary-label">Total Agents</div>

            </a>
            <a href="{{ route('redis.agents.status', 'available') }}" class="stat-card clickable">

                <div class="summary-value" style="color: #27ae60;">{{ $systemStats['available_agents'] ?? 0 }}</div>
                <div class="summary-label">Available</div>

            </a>
            <a href="{{ route('redis.agents.status', 'occupied') }}" class="stat-card clickable">

                <div class="summary-value" style="color: #e74c3c;">{{ $systemStats['occupied_agents'] ?? 0 }}</div>
                <div class="summary-label">Occupied</div>

                </a>
            <a href="{{ route('redis.agents.status', 'break') }}" class="stat-card clickable">

                <div class="summary-value" style="color: #f39c12;">{{ $systemStats['break_agents'] ?? 0 }}</div>
                <div class="summary-label">In Break</div>

            </a>
        </div>
    @endif

    <div class="agents-section">
        <div class="header-with-back">
        <h2 class="section-title">
            {{ $statusFilter ?? 'All' }} Agents ({{ $totalCount ?? 0 }})
        </h2>

         <a href="{{ route('redis.dashboard') }}" class="back-button">← Back to Dashboard</a>
         </div>

        @if(empty($agents))
            <div class="no-agents">
                No agents found for the selected status: <strong>{{ $statusFilter ?? 'All' }}</strong>
            </div>
        @else
            <div class="agent-grid">
                @foreach($agents as $agent)
                    <div class="agent-card {{ strtolower($agent['STATUS'] ?? 'unknown') }}">
                        <div class="agent-header">
                            <div class="agent-id">🤖 Agent {{ $agent['AGENT_ID'] ?? 'Unknown' }}</div>
                            <div class="status-badge status-{{ strtolower($agent['STATUS'] ?? 'unknown') }}">
                                {{ $agent['STATUS'] ?? 'Unknown' }}
                            </div>
                        </div>

                        <div class="agent-details">
                            <div class="detail-row">
                                <span class="detail-label">Scope:</span>
                                <span class="detail-value">{{ $agent['AVAILABLE_SCOPE'] ?? 0 }}/{{ $agent['MAX_SCOPE'] ?? 0 }}</span>
                            </div>

                            @php
                                $scopeUsed = (int)($agent['MAX_SCOPE'] ?? 0) - (int)($agent['AVAILABLE_SCOPE'] ?? 0);
                                $scopePercentage = $agent['MAX_SCOPE'] > 0 ? ($scopeUsed / $agent['MAX_SCOPE']) * 100 : 0;
                            @endphp
                            <div class="scope-bar">
                                <div class="scope-fill" style="width: {{ $scopePercentage }}%"></div>
                            </div>

                            <div class="detail-row">
                                <span class="detail-label">Messages:</span>
                                <span class="detail-value">{{ $agent['MESSAGE_COUNT'] ?? 0 }}</span>
                            </div>

                            @if(isset($agent['BUSY_DURATION']) && $agent['BUSY_DURATION'])
                                <div class="detail-row">
                                    <span class="detail-label">{{ $agent['STATUS'] === 'BUSY' ? 'Busy for:' : 'Status for:' }}</span>
                                    <span class="detail-value">{{ $agent['BUSY_DURATION'] }}</span>
                                </div>
                            @endif

                            @if(isset($agent['CONTACT_TYPE']) && is_array($agent['CONTACT_TYPE']) && !empty($agent['CONTACT_TYPE']))
                                <div style="margin-top: 15px;">
                                    <div class="detail-label">Contact Types:</div>
                                    <div class="contact-types">
                                        @foreach($agent['CONTACT_TYPE'] as $type)
                                            <span class="contact-type">{{ $type }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if(isset($agent['SKILL']) && is_array($agent['SKILL']) && !empty($agent['SKILL']))
                                <div style="margin-top: 15px;">
                                    <div class="detail-label">Skills:</div>
                                    <div class="skill-types">
                                        @foreach($agent['SKILL'] as $skill)
                                            <span class="skill-type">{{ $skill }}</span>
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

    <script>
        // Add some interactivity
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.agent-card');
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

        // Auto-refresh every 10 seconds (longer than main dashboard)
        setTimeout(function() {
            window.location.reload();
        }, 10000);
    </script>
</body>
</html>
