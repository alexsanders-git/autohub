<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Enums\Color;
use App\Enums\Currency;
use App\Enums\DriveType;
use App\Enums\EmissionStandard;
use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use App\Services\PostStatusService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Post form for admins. Dependent selects only offer matching options
 * (brand and body type by vehicle type, model by brand and type, city by region).
 * Filament also validates on save that the value is one of those options (rule "in").
 */
class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    self::vehicleSection(),
                    self::specificationsSection(),
                    Section::make('Description')
                        ->schema([
                            Textarea::make('description')
                                ->hiddenLabel()
                                ->rows(6)
                                ->maxLength(5000),
                        ]),
                ])->columnSpan(2),

                Group::make([
                    self::publicationSection(),
                    self::priceSection(),
                    self::locationSection(),
                ])->columnSpan(1),
            ]);
    }

    private static function vehicleSection(): Section
    {
        return Section::make('Vehicle')
            ->description('The title is generated from brand, model and year.')
            ->columns(2)
            ->schema([
                Select::make('vehicle_type_id')
                    ->label('Vehicle type')
                    ->relationship('vehicleType', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                    ->preload()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Set $set) {
                        $set('brand_id', null);
                        $set('vehicle_model_id', null);
                        $set('body_type_id', null);
                    }),
                Select::make('body_type_id')
                    ->label('Body type')
                    ->relationship(
                        'bodyType',
                        'name',
                        fn (Builder $query, Get $get) => $query
                            ->where('vehicle_type_id', $get('vehicle_type_id'))
                            ->orderBy('sort_order'),
                    )
                    ->preload()
                    ->disabled(fn (Get $get) => blank($get('vehicle_type_id')))
                    ->validationMessages(['in' => 'The body type does not belong to the selected vehicle type.']),
                Select::make('brand_id')
                    ->label('Brand')
                    ->relationship(
                        'brand',
                        'name',
                        // Only brands that have models of the selected type.
                        fn (Builder $query, Get $get) => $query
                            ->whereHas('models', fn (Builder $models) => $models->where('vehicle_type_id', $get('vehicle_type_id')))
                            ->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live()
                    ->disabled(fn (Get $get) => blank($get('vehicle_type_id')))
                    ->afterStateUpdated(fn (Set $set) => $set('vehicle_model_id', null)),
                Select::make('vehicle_model_id')
                    ->label('Model')
                    ->relationship(
                        'vehicleModel',
                        'name',
                        fn (Builder $query, Get $get) => $query
                            ->where('brand_id', $get('brand_id'))
                            ->where('vehicle_type_id', $get('vehicle_type_id'))
                            ->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabled(fn (Get $get) => blank($get('brand_id')))
                    ->validationMessages(['in' => 'The model does not belong to the selected brand and vehicle type.']),
                TextInput::make('year')
                    ->integer()
                    ->required()
                    ->minValue(1900)
                    ->maxValue((int) date('Y') + 1),
                Select::make('condition_id')
                    ->label('Condition')
                    ->relationship('condition', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                    ->preload()
                    ->required(),
                TextInput::make('mileage')
                    ->integer()
                    ->required()
                    ->minValue(0)
                    ->maxValue(2000000)
                    ->suffix('km'),
                TextInput::make('vin')
                    ->label('VIN')
                    ->stripCharacters(' ')
                    ->maxLength(17)
                    ->regex(Post::VIN_REGEX)
                    ->validationMessages(['regex' => 'The VIN must be 17 characters (letters I, O and Q are not allowed).']),
            ]);
    }

    private static function specificationsSection(): Section
    {
        return Section::make('Specifications')
            ->columns(3)
            ->schema([
                Select::make('transmission_id')
                    ->label('Transmission')
                    ->relationship('transmission', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                    ->preload(),
                Select::make('fuel_type_id')
                    ->label('Fuel')
                    ->relationship('fuelType', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                    ->preload(),
                Select::make('drive_type')
                    ->label('Drive')
                    ->options(DriveType::class),
                TextInput::make('engine_power')
                    ->label('Engine power')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(2000)
                    ->suffix('hp'),
                TextInput::make('engine_volume')
                    ->label('Engine volume')
                    ->integer()
                    ->minValue(50)
                    ->maxValue(20000)
                    ->suffix('cm³')
                    ->helperText('Leave empty for electric vehicles.'),
                Select::make('emission_standard')
                    ->label('Emission standard')
                    ->options(EmissionStandard::class),
                TextInput::make('doors')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(9),
                Select::make('color')
                    ->options(Color::class),
            ]);
    }

    private static function publicationSection(): Section
    {
        return Section::make('Publication')
            ->schema([
                Select::make('user_id')
                    ->label('Author')
                    ->relationship('user', 'email')
                    ->getOptionLabelFromRecordUsing(fn (User $user) => "{$user->full_name} ({$user->email})")
                    ->searchable(['first_name', 'last_name', 'email'])
                    ->required(),
                // Not a fillable attribute: applied after save through PostStatusService (same rules as the API).
                Select::make('status')
                    ->options(PostStatus::class)
                    ->default(PostStatus::Active->value)
                    ->required()
                    ->dehydrated(false)
                    ->saveRelationshipsUsing(function (Post $record, PostStatus|string|null $state) {
                        $status = $state instanceof PostStatus ? $state : PostStatus::tryFrom((string) $state);

                        app(PostStatusService::class)->apply($record, $status, auth()->user());
                        $record->save();
                    }),
                Grid::make(2)
                    ->hiddenOn('create')
                    ->schema([
                        TextEntry::make('published_at')
                            ->label('Published')
                            ->dateTime()
                            ->placeholder('Not yet'),
                        // Set by PostStatusService when the post becomes active; archived automatically after it.
                        TextEntry::make('expires_at')
                            ->label('Expires')
                            ->dateTime()
                            ->placeholder('—'),
                        TextEntry::make('sold_at')
                            ->label('Sold')
                            ->dateTime()
                            ->placeholder('—'),
                        TextEntry::make('views_count')
                            ->label('Views')
                            ->numeric(),
                    ]),
            ]);
    }

    private static function priceSection(): Section
    {
        return Section::make('Price')
            ->columns(2)
            ->schema([
                TextInput::make('price')
                    ->integer()
                    ->required()
                    ->minValue(1)
                    ->maxValue(100000000),
                Select::make('currency')
                    ->options(Currency::class)
                    ->default(Currency::USD->value)
                    ->required()
                    ->selectablePlaceholder(false),
                Toggle::make('is_negotiable')
                    ->label('Negotiable'),
                Toggle::make('is_exchange_possible')
                    ->label('Exchange possible'),
            ]);
    }

    private static function locationSection(): Section
    {
        return Section::make('Location')
            ->schema([
                Select::make('region_id')
                    ->label('Region')
                    ->relationship('region', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                    ->preload()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('city_id', null)),
                Select::make('city_id')
                    ->label('City')
                    ->relationship(
                        'city',
                        'name',
                        fn (Builder $query, Get $get) => $query->where('region_id', $get('region_id'))->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabled(fn (Get $get) => blank($get('region_id')))
                    ->validationMessages(['in' => 'The city does not belong to the selected region.']),
            ]);
    }
}
