<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Color: string implements HasLabel
{
    case Black = 'black';
    case White = 'white';
    case Silver = 'silver';
    case Grey = 'grey';
    case Blue = 'blue';
    case Red = 'red';
    case Green = 'green';
    case Brown = 'brown';
    case Beige = 'beige';
    case Yellow = 'yellow';
    case Orange = 'orange';
    case Purple = 'purple';
    case Gold = 'gold';
    case Other = 'other';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }
}
