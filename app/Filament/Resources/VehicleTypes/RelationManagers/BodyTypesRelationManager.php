<?php

namespace App\Filament\Resources\VehicleTypes\RelationManagers;

use App\Filament\Support\DeleteActions;
use App\Filament\Support\FlushesApiCacheOnReorder;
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
 * Body types of the vehicle type, on its edit page. Ordered by drag and drop.
 */
class BodyTypesRelationManager extends RelationManager
{
    use FlushesApiCacheOnReorder;

    protected static string $relationship = 'bodyTypes';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                SlugFields::name(),
                SlugFields::slug()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('vehicle_type_id', $this->getOwnerRecord()->getKey()),
                    ),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('slug')
                    ->color('gray'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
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
