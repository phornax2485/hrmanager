<?php

namespace App\Enums;

enum HolidayType: string
{
    case Fixed = 'fixed';
    case Movable = 'movable';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Fixed',
            self::Movable => 'Movable',
        };
    }
}
