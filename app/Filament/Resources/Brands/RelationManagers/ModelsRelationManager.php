<?php

namespace App\Filament\Resources\Brands\RelationManagers;

use App\Filament\Support\DeleteActions;
use App\Filament\Support\SlugFields;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Models of the brand, on the brand edit page.
 */
class ModelsRelationManager extends RelationManager
{
    protected static string $relationship = 'models';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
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
                            ->where('brand_id', $this->getOwnerRecord()->getKey())
                            ->where('vehicle_type_id', $get('vehicle_type_id')),
                    ),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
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
                SelectFilter::make('vehicleType')
                    ->label('Vehicle type')
                    ->relationship('vehicleType', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                    ->preload(),
            ])
            ->headerActions([
                CreateAction::make(),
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
}
