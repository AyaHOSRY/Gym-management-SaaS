<?php

namespace App\Enums;

enum GymClassStatus: string
{
    case Scheduled = 'scheduled';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match($this) {
            self::Scheduled => 'Scheduled',
            self::Cancelled => 'Cancelled',
            self::Completed => 'Completed',
        };
    }

    public function badgeColor(): string
    {
        return match($this) {
            self::Scheduled => 'blue',
            self::Cancelled => 'red',
            self::Completed => 'gray',
        };
    }

    public function isBookable(): bool
    {
        return $this === self::Scheduled;
    }
}
