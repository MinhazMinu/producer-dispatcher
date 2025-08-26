<?php

namespace App\Providers;

use App\Console\Commands\ConsumeHighPriorityMessages;
use App\Console\Commands\ConsumeLowPriorityMessages;
use App\Console\Commands\ConsumeAllMessages;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ConsumeHighPriorityMessages::class,
                ConsumeLowPriorityMessages::class,
                // ConsumeAllMessages::class,
            ]);
        }
    }
}
