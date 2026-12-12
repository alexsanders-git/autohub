<?php

namespace App\Filament\Resources\Transmissions;

use App\Filament\Resources\Transmissions\Pages\ManageTransmissions;
use App\Filament\Support\OrderedDictionary;
use App\Models\Transmission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Manual, automatic, CVT, ... Short list, ordered manually, edited in modals.
 */
class TransmissionResource extends Resource
{
    protected static ?string $model = Transmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Vehicles';

    protected static ?int $navigationSort = 5;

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
            'index' => ManageTransmissions::route('/'),
        ];
    }
}
