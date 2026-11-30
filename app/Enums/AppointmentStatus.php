<?php

namespace App\Enums;

/**
 * Where a booking is in its life. Stored as a string in appointments.status.
 * Milestone 2 (the live line) adds checked_in, serving, done and skipped.
 */
enum AppointmentStatus: string
{
    case Booked = 'booked';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Booked => 'Booked',
            self::Cancelled => 'Cancelled',
        };
    }
}
