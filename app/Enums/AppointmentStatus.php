<?php

namespace App\Enums;

/**
 * Where a booking is in its life. Stored as a string in appointments.status.
 * booked -> checked_in (staff checked them in at the clinic and gave them a number)
 * booked -> cancelled
 */
enum AppointmentStatus: string
{
    case Booked = 'booked';
    case CheckedIn = 'checked_in';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Booked => 'Booked',
            self::CheckedIn => 'Checked in',
            self::Cancelled => 'Cancelled',
        };
    }
}
