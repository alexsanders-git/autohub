<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum EmissionStandard: string implements HasLabel
{
    case Euro1 = 'euro_1';
    case Euro2 = 'euro_2';
    case Euro3 = 'euro_3';
    case Euro4 = 'euro_4';
    case Euro5 = 'euro_5';
    case Euro6 = 'euro_6';

    public function getLabel(): string
    {
        return 'Euro '.substr($this->value, -1);
    }
}
