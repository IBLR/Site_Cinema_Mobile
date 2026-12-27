<?php

declare(strict_types=1);

namespace App\Enum;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente de paiement',
            self::Paid => 'Payée',
            self::Cancelled => 'Annulée',
        };
    }
}
