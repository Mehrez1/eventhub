<?php

namespace App\Enum;

enum ReservationStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente',
            self::CONFIRMED => 'Confirmée',
            self::CANCELLED => 'Annulée',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::CONFIRMED => 'bg-success-subtle text-success border border-success-subtle',
            self::CANCELLED => 'bg-danger-subtle text-danger border border-danger-subtle',
        };
    }
}
