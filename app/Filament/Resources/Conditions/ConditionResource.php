<?php

namespace App\Filament\Resources\Conditions;

use App\Filament\Resources\Conditions\Pages\ManageConditions;
use App\Filament\Support\OrderedDictionary;
use App\Models\Condition;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Undamaged, repaired, damaged, ... Short list, ordered manually, edited in modals.
 */
class ConditionResource extends Resource
{
    protected static ?string $model = Condition::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'Vehicles';

    protected static ?int $navigationSort = 7;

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
            'index' => ManageConditions::route('/'),
        ];
    }
}
