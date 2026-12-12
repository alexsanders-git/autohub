<?php

namespace App\Filament\Support;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Form and table for short dictionaries with a manual display order
 * (transmissions, fuel types, conditions): name + slug, drag-and-drop order,
 * create/edit in modals, row and bulk delete.
 */
class OrderedDictionary
{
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
            ])
            // Display order in lists and dropdowns; drag rows to change it.
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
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
