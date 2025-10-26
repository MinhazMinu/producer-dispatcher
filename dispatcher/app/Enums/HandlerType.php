<?php

namespace App\Enums;

enum HandlerType: string
{
    case Facebook = 'facebook';
    case FacebookMessenger = 'facebook_messenger';
    case WhatsApp = 'whatsapp';
    case Website = 'website';
    case CorporateApp = 'corporate_app';
    case Instagram = 'instagram';
    case InstagramMessage = 'instagram_message';
    case Email = 'email';
    case UnknownSource = 'unknown_source';

    public function label(): string
    {
        return match ($this) {
            self::Facebook => 'Facebook',
            self::FacebookMessenger => 'Facebook Messenger',
            self::WhatsApp => 'WhatsApp',
            self::Website => 'Website',
            self::CorporateApp => 'Corporate App',
            self::Instagram => 'Instagram',
            self::InstagramMessage => 'Instagram Message',
            self::Email => 'Email',
            self::UnknownSource => 'Unknown Source',
        };
    }

    public function weight(): int
    {
        return match ($this) {
            self::Email => 1,
            self::Facebook => 1,
            self::FacebookMessenger => 2,
            self::WhatsApp => 2,
            self::Website => 1,
            self::CorporateApp => 1,
            self::Instagram => 1,
            self::InstagramMessage => 2,
            self::UnknownSource => 1,
        };
    }
}
