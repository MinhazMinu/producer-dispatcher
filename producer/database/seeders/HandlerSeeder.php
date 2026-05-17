<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Enums\HandlerType;
use App\Models\Handler;

class HandlerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $handlers = [
            [
                'name' => HandlerType::WhatsApp->value,
                'api_key' => env('DISPATCHER_WHATSAPP_API_KEY'),
            ],
            [
                'name' => HandlerType::FacebookPage->value,
                'api_key' => env('DISPATCHER_FACEBOOK_PAGE_API_KEY'),
            ],
            [
                'name' => HandlerType::FacebookMessenger->value,
                'api_key' => env('DISPATCHER_MESSENGER_API_KEY'),
            ],
            [
                'name' => HandlerType::Instagram->value,
                'api_key' => env('DISPATCHER_INSTAGRAM_API_KEY'),
            ],
            [
                'name' => HandlerType::Webchat->value,
                'api_key' => env('DISPATCHER_WEBSITE_API_KEY'),
            ],
            [
                'name' => HandlerType::Email->value,
                'api_key' => env('DISPATCHER_EMAIL_API_KEY'),
            ],
        ];

        foreach ($handlers as $handler) {
            Handler::updateOrCreate(
                ['name' => $handler['name']],
                ['api_key' => $handler['api_key']]
            );
        }
    }
}