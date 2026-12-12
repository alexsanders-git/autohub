<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Filament\Support\SlugFields;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BrandForm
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
