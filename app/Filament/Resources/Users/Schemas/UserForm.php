<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profile')
                    ->columns(2)
                    ->schema([
                        TextInput::make('first_name')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('last_name')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')
                            ->tel()
                            ->required()
                            ->placeholder('+380501234567')
                            ->helperText('International format. Spaces, dashes and brackets are removed automatically.')
                            // Applied before validation and saving.
                            ->stripCharacters(User::PHONE_SEPARATORS)
                            ->regex(User::PHONE_REGEX)
                            ->validationMessages(['regex' => 'The phone must be in international format, e.g. +380501234567.'])
                            ->unique(ignoreRecord: true),
                    ]),

                Section::make('Password')
                    ->description(fn (string $operation) => $operation === 'edit' ? 'Leave empty to keep the current password.' : null)
                    ->columns(2)
                    ->schema([
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation) => $operation === 'create')
                            ->rule(Password::defaults())
                            ->same('password_confirmation')
                            // The "hashed" cast on the model hashes the value; skip it when empty.
                            ->dehydrated(fn (?string $state) => filled($state)),
                        TextInput::make('password_confirmation')
                            ->password()
                            ->revealable()
                            ->required(fn (Get $get) => filled($get('password')))
                            ->dehydrated(false),
                    ]),

                Section::make('Access')
                    ->columns(2)
                    ->schema([
                        // is_admin and email_verified_at are not mass assignable, so they are saved explicitly.
                        Toggle::make('is_admin')
                            ->label('Administrator')
                            ->helperText('Can sign in to this admin panel.')
                            // An admin cannot remove their own admin rights.
                            ->disabled(fn (?User $record) => $record !== null && $record->is(auth()->user()))
                            ->dehydrated(false)
                            ->saveRelationshipsUsing(function (User $record, ?bool $state) {
                                $record->forceFill(['is_admin' => (bool) $state])->save();
                            }),
                        Toggle::make('is_verified')
                            ->label('Email verified')
                            ->formatStateUsing(fn (?User $record, ?bool $state) => $record
                                ? $record->email_verified_at !== null
                                : ($state ?? true))
                            ->dehydrated(false)
                            ->saveRelationshipsUsing(function (User $record, ?bool $state) {
                                $record->forceFill([
                                    // Keep the original verification date if it was already verified.
                                    'email_verified_at' => $state ? ($record->email_verified_at ?? now()) : null,
                                ])->save();
                            }),
                    ]),
            ]);
    }
}
