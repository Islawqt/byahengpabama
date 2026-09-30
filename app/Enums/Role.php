<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Inspector = 'inspector';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Inspector => 'Line Inspector',
        };
    }
}
