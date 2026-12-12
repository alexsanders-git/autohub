<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Prices are in US dollars for now; add cases here when other currencies are needed.
 */
enum Currency: string implements HasLabel
{
    case USD = 'USD';

    public function getLabel(): string
    {
        return match ($this) {
            self::USD => 'US Dollar',
        };
    }

    public function symbol(): string
    {
        return match ($this) {
            self::USD => '$',
        };
    }
}
