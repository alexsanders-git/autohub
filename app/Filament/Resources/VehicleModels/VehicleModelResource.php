<?php

namespace App\Filament\Resources\VehicleModels;

use App\Filament\Resources\VehicleModels\Pages\ManageVehicleModels;
use App\Filament\Support\DeleteActions;
use App\Filament\Support\SlugFields;
use App\Models\VehicleModel;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/**
 * All models in one list (create/edit in modals). Models of a single brand
 * can also be managed on the brand edit page.
 */
class VehicleModelResource extends Resource
{
    protected static ?string $model = VehicleModel::class;

    protected static ?string $slug = 'models';

    protected static ?string $modelLabel = 'model';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Vehicles';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('brand_id')
                    ->relationship('brand', 'name', fn (Builder $query) => $query->orderBy('name'))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live(),
                Select::make('vehicle_type_id')
                    ->label('Vehicle type')
                    ->relationship('vehicleType', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                    ->preload()
                    ->required()
                    ->live(),
                SlugFields::name(),
                SlugFields::slug()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get) => $rule
                            ->where('brand_id', $get('brand_id'))
                            ->where('vehicle_type_id', $get('vehicle_type_id')),
                    ),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('brand.name')
                    ->label('Brand')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vehicleType.name')
                    ->label('Vehicle type')
                    ->badge()
                    ->sortable(),
                TextColumn::make('slug')
                    ->color('gray'),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('brand')
                    ->relationship('brand', 'name', fn (Builder $query) => $query->orderBy('name'))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('vehicleType')
                    ->label('Vehicle type')
                    ->relationship('vehicleType', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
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
            'index' => ManageVehicleModels::route('/'),
        ];
    }
}
