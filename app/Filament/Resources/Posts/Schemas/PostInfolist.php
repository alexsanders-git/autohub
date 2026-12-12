<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Models\Post;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make('Vehicle')
                        ->columns(3)
                        ->schema([
                            TextEntry::make('vehicleType.name')->label('Vehicle type'),
                            TextEntry::make('brand.name')->label('Brand'),
                            TextEntry::make('vehicleModel.name')->label('Model'),
                            TextEntry::make('bodyType.name')->label('Body type')->placeholder('—'),
                            TextEntry::make('year'),
                            TextEntry::make('condition.name')->label('Condition'),
                            TextEntry::make('mileage')->numeric()->suffix(' km'),
                            TextEntry::make('vin')->label('VIN')->copyable()->placeholder('—'),
                        ]),
                    Section::make('Specifications')
                        ->columns(3)
                        ->schema([
                            TextEntry::make('transmission.name')->label('Transmission')->placeholder('—'),
                            TextEntry::make('fuelType.name')->label('Fuel')->placeholder('—'),
                            TextEntry::make('drive_type')->label('Drive')->placeholder('—'),
                            TextEntry::make('engine_power')->label('Engine power')->suffix(' hp')->placeholder('—'),
                            TextEntry::make('engine_volume')->label('Engine volume')->suffix(' cm³')->placeholder('—'),
                            TextEntry::make('emission_standard')->label('Emission standard')->placeholder('—'),
                            TextEntry::make('doors')->placeholder('—'),
                            TextEntry::make('color')->placeholder('—'),
                        ]),
                    Section::make('Description')
                        ->schema([
                            TextEntry::make('description')->hiddenLabel()->placeholder('No description.'),
                        ]),
                ])->columnSpan(2),

                Group::make([
                    Section::make('Publication')
                        ->schema([
                            TextEntry::make('user.email')
                                ->label('Author')
                                ->formatStateUsing(fn (Post $record) => "{$record->user->full_name} ({$record->user->email})"),
                            TextEntry::make('status')->badge(),
                            TextEntry::make('published_at')->label('Published')->dateTime()->placeholder('Not yet'),
                            TextEntry::make('expires_at')->label('Expires')->dateTime()->placeholder('—')->visible(fn (Post $record) => $record->expires_at !== null),
                            TextEntry::make('sold_at')->label('Sold')->dateTime()->visible(fn (Post $record) => $record->sold_at !== null),
                            TextEntry::make('views_count')->label('Views')->numeric(),
                            TextEntry::make('slug')->color('gray'),
                            TextEntry::make('deleted_at')->label('Deleted')->dateTime()->visible(fn (Post $record) => $record->trashed()),
                        ]),
                    Section::make('Price')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('price')->money(fn (Post $record) => $record->currency->value)->columnSpanFull(),
                            IconEntry::make('is_negotiable')->label('Negotiable')->boolean(),
                            IconEntry::make('is_exchange_possible')->label('Exchange possible')->boolean(),
                        ]),
                    Section::make('Location')
                        ->schema([
                            TextEntry::make('city.name')->label('City'),
                            TextEntry::make('region.name')->label('Region'),
                        ]),
                ])->columnSpan(1),
            ]);
    }
}
