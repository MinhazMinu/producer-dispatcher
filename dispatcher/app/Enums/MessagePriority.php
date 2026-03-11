<?php

namespace App\Enums;

enum MessagePriority: string
{
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    public function label(): string
    {
        return match ($this) {
            self::High => 'High Priority',
            self::Medium => 'Medium Priority',
            self::Low => 'Low Priority',
        };
    }

    public function queueKey(): string
    {
        return match ($this) {
            self::High => 'pending_messages_high',
            self::Medium => 'pending_messages_medium',
            self::Low => 'pending_messages_low',
        };
    }

    public static function fromSource(string $source): self
    {
        return match (strtolower($source)) {
            // High priority - Real-time messaging platforms
            'whatsapp' => self::High,
            'facebook_messenger' => self::High,
            'instagram_message' => self::High,
            'webchat' => self::High,        // Live chat is urgent
            'corporate_app' => self::High,  // Internal app is urgent

            // Medium priority - Social media posts
            'facebook_page' => self::Medium,
            'instagram' => self::Medium,

            // Low priority - Asynchronous communication
            'email' => self::Low,

            // Default to medium for unknown sources
            default => self::Medium,
        };
    }

    public function processingOrder(): int
    {
        return match ($this) {
            self::High => 1,    // Process first
            self::Medium => 2,  // Process second
            self::Low => 3,     // Process last
        };
    }
}
