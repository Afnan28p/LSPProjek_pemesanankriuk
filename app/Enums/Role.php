<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Pelanggan = 'pelanggan';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Pelanggan => 'Pelanggan',
        };
    }

    /** Warna badge: neutral, success, warning, info, destructive, atau brand. */
    public function tone(): string
    {
        return match ($this) {
            self::Admin => 'info',
            self::Pelanggan => 'neutral',
        };
    }
}
