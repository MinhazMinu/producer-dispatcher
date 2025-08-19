<?php

namespace App\Enums;

enum HandlerType: string
{
    case Whatsapp = 'whatsapp';
    case FacebookMessenger = 'facebook_messanger';
    case FacebookPage = 'facebook_page';
    case Email = 'email';

    public function label(): string
    {
        return match ($this) {
            self::Whatsapp => 'WhatsApp',
            self::FacebookMessenger => 'Facebook Messenger',
            self::FacebookPage => 'Facebook Page',
            self::Email => 'Email',
        };
    }
}
