<?php

use Illuminate\Support\Facades\Broadcast;
use App\Events\IncomingAcknowledgment;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

// Public channels for agent message assignment
// Format: source.agent_id (e.g., whatsapp.1, email.3)
Broadcast::channel('{source}.{agentId}', function ($user, $source, $agentId) {
    // For now, allow all connections - you can add authentication logic here
    return true;
});

// Channel for receiving acknowledgments from App 2 (Reverb server)
Broadcast::channel('ack.incoming', function ($user, $data) {
    // Process incoming acknowledgment
    event(new IncomingAcknowledgment($data));
    return true;
});

// Optional: Private channels for specific agent authentication
Broadcast::channel('agent.{agentId}', function ($user, $agentId) {
    // Add authentication logic here if needed
    // For example: return $user->id === (int) $agentId;
    return true;
});
