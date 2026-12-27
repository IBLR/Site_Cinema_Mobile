<?php

declare(strict_types=1);

namespace App\Enum;

enum ScreeningStatus: string
{
    case Scheduled = 'scheduled';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Programmée',
            self::Cancelled => 'Annulée',
            self::Completed => 'Terminée',
        };
    }
}
