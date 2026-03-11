<?php

namespace App\Enums;

enum HandlerType: string
{
    case FacebookPage = 'facebook_page';
    case FacebookMessenger = 'facebook_messenger';
    case WhatsApp = 'whatsapp';
    case Webchat = 'webchat';
    case CorporateApp = 'corporate_app';
    case Instagram = 'instagram';
    case InstagramMessage = 'instagram_message';
    case Email = 'email';

    public function label(): string
    {
        return match ($this) {
            self::FacebookPage => 'Facebook Page',
            self::FacebookMessenger => 'Facebook Messenger',
            self::WhatsApp => 'WhatsApp',
            self::Webchat => 'Webchat',
            self::CorporateApp => 'Corporate App',
            self::Instagram => 'Instagram',
            self::InstagramMessage => 'Instagram Message',
            self::Email => 'Email',
        };
    }
}
