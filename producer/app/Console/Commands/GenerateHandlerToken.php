<?php

namespace App\Console\Commands;

use App\Models\Handler;
use Illuminate\Console\Command;

class GenerateHandlerToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'token:generate {name}';
    protected $description = 'Generates an API token for a handler.';


    public function handle()
    {
        // get enum value from $this->argument('name')
        $handlerType = \App\Enums\HandlerType::tryFrom($this->argument('name'));
        if (!$handlerType) {
            $this->error("Invalid handler type: {$this->argument('name')}");
            return 1;
        }

        $handler = Handler::firstOrCreate(['name' => $this->argument('name')]);

        if ($handler->tokens()->exists()) {
            $this->info("Handler '{$handler->name}' already has a token.");
            return;
        }

        $token = $handler->createToken($this->argument('name'));

        $this->info("Token for '{$handler->name}':");
        $this->comment($token->plainTextToken);
    }
}
