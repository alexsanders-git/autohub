<?php

namespace App\Filament\Resources\VehicleTypes;

use App\Filament\Resources\VehicleTypes\Pages\ManageVehicleTypes;
use App\Filament\Support\DeleteActions;
use App\Filament\Support\SlugFields;
use App\Models\VehicleType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Car, truck, motorcycle. A short list, so create/edit happen in modals.
 */
class VehicleTypeResource extends Resource
{
    protected static ?string $model = VehicleType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Vehicles';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Types';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                SlugFields::name(),
                SlugFields::slug()->unique(ignoreRecord: true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('slug')
                    ->color('gray'),
                TextColumn::make('models_count')
                    ->label('Models')
                    ->counts('models'),
            ])
            // Display order in lists and dropdowns; drag rows to change it.
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                // Refused (with a message) while the type still has models.
                DeleteActions::row(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteActions::bulk(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVehicleTypes::route('/'),
        ];
    }
}
