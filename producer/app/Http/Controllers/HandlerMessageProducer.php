<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HandlerMessageProducer extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        /*
    "Source": "WHATSAPP",
    "TraceId": "687f844517058",
    "Sender": "8801847270265",
    "Timestamp": 1753187374,
    "Message": "No text message",
    "AttachmentId": ["1035020265451894", "2000938137328328", "1750897369133126", "1059971649635878", "1065174852416523"],
    "Attachments": [
        "https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=1035020265451894&ext=1753187688&hash=ARnBpM31zMy6CeAGs0vgoC6vHXS7KQDwHQOy7TfEiLQqSQ",
        "https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=2000938137328328&ext=1753187689&hash=ARkbjOmC3yU_78HsOL-omqCCZbstYgCzAxfT_0OH_cdfxQ",
        "https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=1750897369133126&ext=1753187690&hash=ARkDMaNPsdv7849Eb2hlMW6bO0ZEqiU7yowfW4Uu8ntLNQ",
        "https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=1059971649635878&ext=1753187691&hash=ARmi_d-tOZRaOU4vMb03rF6xM9YElC2LQGU-Svfe3i0TOA",
        "https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=1065174852416523&ext=1753187692&hash=ARl9tqeUjQKgiXU6CIziDTnAuAaUJxKe0N2ttYloMsVPXA"
    ],
    "Subject": "Final WhatsApp Batch"
        */

        // Get the authenticated handler
        $handler = $request->user();

        // Validate the request
        $validated = $request->validate([
            'source'        => ['required', Rule::enum(\App\Enums\HandlerType::class)],
            'traceId'       => 'required|string',
        ]);





        // Process the message (add your business logic here)
        // For now, just return a success response

        return response()->json([
            'message' => 'Message received successfully',
            'handler' => $handler->name,
            'data' => $validated,
            'timestamp' => now()
        ], 200);
    }
}
