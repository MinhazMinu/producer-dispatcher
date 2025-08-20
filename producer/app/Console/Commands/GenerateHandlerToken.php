<?php

namespace App\Console\Commands;

use App\Models\Handler;
use Illuminate\Console\Command;

class GenerateHandlerToken extends Command
{
    protected $signature = 'token:generate {name}';
    protected $description = 'Generates a new API token for a handler.';

    public function handle()
    {
        $handlerType = \App\Enums\HandlerType::tryFrom($this->argument('name'));

        if (!$handlerType) {
            $this->error("Invalid handler type: {$this->argument('name')}");
            return 1;
        }

        // Generate a new API key and retrieve or create the handler
        $handler = Handler::where('name', $this->argument('name'))->first();

        if ($handler) {
            return $this->error("Handler '{$handler->name}' already exists. Use a different name.");
        }

        // Create new handler with both name and api_key
        $handler = Handler::create([
            'name' => $this->argument('name'),
            'api_key' => \Illuminate\Support\Str::random(32)
        ]);

        // The previous token is no longer valid, so delete it.
        $handler->tokens()->delete();

        // Create a new token for the handler
        $token = $handler->createToken($this->argument('name'));

        $this->info("New token for '{$handler->name}':");
        $this->comment($token->plainTextToken);

        return 0; // Return 0 on success
    }
}
