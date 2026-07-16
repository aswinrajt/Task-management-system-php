<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Head = 'head';
    case User = 'user';

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    public function isHead(): bool
    {
        return $this === self::Head;
    }

    public function isElevated(): bool
    {
        return $this === self::Admin || $this === self::Head;
    }
}
