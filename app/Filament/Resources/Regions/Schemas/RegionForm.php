<?php

namespace App\Filament\Resources\Regions\Schemas;

use App\Filament\Support\SlugFields;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RegionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        SlugFields::name(),
                        SlugFields::slug()->unique(ignoreRecord: true),
                    ]),
            ]);
    }
}
