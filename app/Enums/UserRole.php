<?php

namespace App\Enums;

enum UserRole: string
{
    case Mahasiswa = 'mahasiswa';
    case Vendor = 'vendor';
    case Admin = 'admin';

    /**
     * Get the human-readable label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Mahasiswa => 'Mahasiswa',
            self::Vendor => 'Vendor',
            self::Admin => 'Admin',
        };
    }

    /**
     * Get the dashboard route name for the role.
     */
    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Mahasiswa => 'mahasiswa.dashboard',
            self::Vendor => 'vendor.dashboard',
            self::Admin => 'admin.dashboard',
        };
    }

    /**
     * All backed values of the enum.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
