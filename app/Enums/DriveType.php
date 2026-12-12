<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Fixed list: changing it means changing code (filters, display), so it is not editable in the admin panel.
 */
enum DriveType: string implements HasLabel
{
    case Front = 'front';
    case Rear = 'rear';
    case All = 'all';

    public function getLabel(): string
    {
        return match ($this) {
            self::Front => 'Front-wheel drive',
            self::Rear => 'Rear-wheel drive',
            self::All => 'All-wheel drive',
        };
    }
}
