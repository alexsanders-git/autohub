<?php

namespace App\Enums;

enum DriveType: string
{
    case Front = 'front';
    case Rear = 'rear';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::Front => 'Front-wheel drive',
            self::Rear => 'Rear-wheel drive',
            self::All => 'All-wheel drive',
        };
    }
}
