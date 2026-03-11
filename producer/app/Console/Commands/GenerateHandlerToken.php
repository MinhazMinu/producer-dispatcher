<?php

namespace App\Console\Commands;

use App\Models\Handler;
use Illuminate\Console\Command;

class GenerateHandlerToken extends Command
{
    protected $signature = 'token:generate';
    protected $description = 'Generates a new API token for a handler.';

    public function handle()
    {
        // Get all the values from the HandlerType enum
        $handlerTypes = \App\Enums\HandlerType::cases();


        // for each handler type do below code
        foreach ($handlerTypes as $type) {

            $this->info("Processing handler type: {$type->value}");
            // Check if a handler with the given name already exists
            $handler = Handler::where('name', $type->value)->first();

            if ($handler) {
                // If the handler already exists, we can skip creating a new one
                $this->info("Handler '{$type->label()}' already exists. Skipping creation.");
                continue;
            }

            // Create new handler with both name and api_key
            $handler = Handler::create([
                'name' => $type->value,
                'api_key' => \Illuminate\Support\Str::random(32)
            ]);

            // The previous token is no longer valid, so delete it.
            // $handler->tokens()->delete();
        }
        return 0;
    }
}
