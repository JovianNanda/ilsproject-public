<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Employee = 'employee';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Employee => 'Employee',
        };
    }

    public function indonesianLabel(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik',
            self::Employee => 'Karyawan',
        };
    }
}
