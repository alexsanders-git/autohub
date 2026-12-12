<?php

namespace App\Filament\Support;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

/**
 * "Name + slug" inputs shared by all dictionary forms.
 * The slug is filled from the name while it has not been edited by hand.
 * Uniqueness rules are added by each form (they differ: global or per parent).
 */
class SlugFields
{
    public const SLUG_REGEX = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public static function name(string $field = 'name'): TextInput
    {
        return TextInput::make($field)
            ->required()
            ->maxLength(100)
            ->live(onBlur: true)
            ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state) {
                // Follow the name only if the slug is empty or still matches the previous name.
                if (blank($get('slug')) || $get('slug') === Str::slug((string) $old)) {
                    $set('slug', Str::slug((string) $state));
                }
            });
    }

    public static function slug(): TextInput
    {
        return TextInput::make('slug')
            ->required()
            ->maxLength(100)
            ->regex(self::SLUG_REGEX)
            ->validationMessages(['regex' => 'Use lowercase latin letters, digits and dashes, e.g. "los-santos".'])
            ->helperText('Used in URLs and filters. Filled from the name automatically.');
    }
}
