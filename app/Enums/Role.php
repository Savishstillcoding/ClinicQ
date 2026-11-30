<?php

namespace App\Enums;

/**
 * The three kinds of account. Stored as a string in users.role.
 */
enum Role: string
{
    case Patient = 'patient';
    case Staff = 'staff';   // nurses and receptionists
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Patient => 'Patient',
            self::Staff => 'Staff',
            self::Admin => 'Admin',
        };
    }
}
