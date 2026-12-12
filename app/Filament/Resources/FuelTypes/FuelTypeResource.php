<?php

namespace App\Filament\Resources\FuelTypes;

use App\Filament\Resources\FuelTypes\Pages\ManageFuelTypes;
use App\Filament\Support\OrderedDictionary;
use App\Models\FuelType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Petrol, diesel, electric, ... Short list, ordered manually, edited in modals.
 */
class FuelTypeResource extends Resource
{
    protected static ?string $model = FuelType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static string|UnitEnum|null $navigationGroup = 'Vehicles';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return OrderedDictionary::form($schema);
    }

    public static function table(Table $table): Table
    {
        return OrderedDictionary::table($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFuelTypes::route('/'),
        ];
    }
}
