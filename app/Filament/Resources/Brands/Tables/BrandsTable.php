<?php

namespace App\Filament\Resources\Brands\Tables;

use App\Filament\Support\DeleteActions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BrandsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->color('gray'),
                TextColumn::make('models_count')
                    ->label('Models')
                    ->counts('models')
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->filters([
                // Brands that have models of the selected type (e.g. motorcycle brands).
                SelectFilter::make('vehicle_type')
                    ->label('Vehicle type')
                    ->relationship('models.vehicleType', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
                // Refused (with a message) while the brand still has models.
                DeleteActions::row(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteActions::bulk(),
                ]),
            ]);
    }
}
