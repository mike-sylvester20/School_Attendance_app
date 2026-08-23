<?php

declare(strict_types=1);

namespace App\Enums;

enum SessionStatus: string
{
    case Scheduled = 'scheduled';
    case ScanningActive = 'scanning_active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::ScanningActive => 'Scanning Active',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }
}
