<?php

namespace App\Http\Requests\Posts;

use App\Enums\Color;
use App\Enums\DriveType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of the public post search. Dictionaries are filtered by slug, so filters can be kept
 * in readable frontend URLs; an unknown model, body type or city slug simply finds nothing.
 * Multi-value filters accept a list (`fuel_type[]=petrol&fuel_type[]=diesel`) or a comma-separated
 * string (`fuel_type=petrol,diesel`). Empty filters (`fuel_type=`) are ignored.
 */
class SearchPostsRequest extends FormRequest
{
    public const SORTS = ['newest', 'price_asc', 'price_desc', 'year_desc', 'year_asc', 'mileage_asc'];

    public const MULTI_VALUE = ['body_type', 'transmission', 'fuel_type', 'condition', 'drive_type', 'color'];

    protected function prepareForValidation(): void
    {
        foreach (self::MULTI_VALUE as $key) {
            if (! $this->has($key)) {
                continue;
            }

            // Empty strings arrive as null (ConvertEmptyStringsToNull).
            $value = $this->input($key) ?? '';

            if (is_string($value)) {
                $this->merge([$key => array_values(array_filter(array_map('trim', explode(',', $value)), 'strlen'))]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /**
             * Search in the title (brand, model, year).
             *
             * @example camry
             */
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            /**
             * Vehicle type slug.
             *
             * @example car
             */
            'vehicle_type' => ['nullable', 'string', 'required_with:body_type', Rule::exists('vehicle_types', 'slug')],
            /**
             * Brand slug.
             *
             * @example toyota
             */
            'brand' => ['nullable', 'string', 'required_with:model', Rule::exists('brands', 'slug')],
            /**
             * Model slug; requires `brand`.
             *
             * @example camry
             */
            'model' => ['sometimes', 'nullable', 'string'],
            /** Body type slugs; requires `vehicle_type`. */
            'body_type' => ['sometimes', 'array'],
            'body_type.*' => ['string'],
            /** Transmission slugs. */
            'transmission' => ['sometimes', 'array'],
            'transmission.*' => ['string', Rule::exists('transmissions', 'slug')],
            /** Fuel type slugs. */
            'fuel_type' => ['sometimes', 'array'],
            'fuel_type.*' => ['string', Rule::exists('fuel_types', 'slug')],
            /** Condition slugs. */
            'condition' => ['sometimes', 'array'],
            'condition.*' => ['string', Rule::exists('conditions', 'slug')],
            /** Drive type values. */
            'drive_type' => ['sometimes', 'array'],
            'drive_type.*' => [Rule::enum(DriveType::class)],
            /** Color values. */
            'color' => ['sometimes', 'array'],
            'color.*' => [Rule::enum(Color::class)],
            /**
             * Region slug.
             *
             * @example san-andreas
             */
            'region' => ['nullable', 'string', 'required_with:city', Rule::exists('regions', 'slug')],
            /**
             * City slug; requires `region`.
             *
             * @example los-santos
             */
            'city' => ['sometimes', 'nullable', 'string'],
            'year_from' => ['sometimes', 'nullable', 'integer', 'min:1900'],
            'year_to' => ['sometimes', 'nullable', 'integer', 'min:1900'],
            'price_from' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'price_to' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'mileage_from' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'mileage_to' => ['sometimes', 'nullable', 'integer', 'min:0'],
            /** Only posts open to an exchange. */
            'exchange' => ['sometimes', 'boolean'],
            /** Defaults to `newest`. */
            'sort' => ['sometimes', Rule::in(self::SORTS)],
            /** Posts per page, 1–50 (default 20). */
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
