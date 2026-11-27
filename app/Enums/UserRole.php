<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';
    case Barber = 'barber';
    case Customer = 'customer';

    /**
     * The human-readable name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Owner',
            self::Staff => 'Receptionist',
            self::Barber => 'Barber',
            self::Customer => 'Customer',
        };
    }

    /**
     * The named route the role lands on after signing in.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin, self::Staff => 'admin.dashboard',
            self::Barber => 'admin.appointments.index',
            self::Customer => 'home',
        };
    }

    /**
     * Roles that may access management screens.
     */
    public function isManagement(): bool
    {
        return $this === self::Admin || $this === self::Staff;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
