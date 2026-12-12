<?php

namespace App\Filament\Resources\Regions\RelationManagers;

use App\Filament\Support\DeleteActions;
use App\Filament\Support\SlugFields;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Cities of the region, on the region edit page.
 */
class CitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'cities';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                SlugFields::name(),
                SlugFields::slug()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('region_id', $this->getOwnerRecord()->getKey()),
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
                TextColumn::make('slug')
                    ->color('gray'),
            ])
            ->defaultSort('name')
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
