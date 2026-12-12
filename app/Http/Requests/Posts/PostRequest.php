<?php

namespace App\Http\Requests\Posts;

use App\Enums\Color;
use App\Enums\Currency;
use App\Enums\DriveType;
use App\Enums\EmissionStandard;
use App\Enums\PostStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create and full update (PUT) of a post. Cross-checks that the model belongs to
 * the brand and vehicle type, the body type to the vehicle type and the city to the region.
 */
class PostRequest extends FormRequest
{
    /**
     * VIN: 17 characters, letters I, O and Q are not allowed.
     */
    public const VIN_REGEX = '/^[A-HJ-NPR-Z0-9]{17}$/';

    protected function prepareForValidation(): void
    {
        if ($this->filled('vin')) {
            $this->merge(['vin' => strtoupper(str_replace(' ', '', (string) $this->input('vin')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $statuses = $this->user()?->is_admin
            ? PostStatus::cases()
            : PostStatus::authorSelectable();

        return [
            'vehicle_type_id' => ['required', 'integer', 'exists:vehicle_types,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            /** Must belong to the selected brand and vehicle type. */
            'vehicle_model_id' => [
                'required', 'integer',
                Rule::exists('vehicle_models', 'id')
                    ->where('brand_id', $this->integer('brand_id'))
                    ->where('vehicle_type_id', $this->integer('vehicle_type_id')),
            ],
            /** Must belong to the selected vehicle type. */
            'body_type_id' => [
                'nullable', 'integer',
                Rule::exists('body_types', 'id')->where('vehicle_type_id', $this->integer('vehicle_type_id')),
            ],
            'transmission_id' => ['nullable', 'integer', 'exists:transmissions,id'],
            'fuel_type_id' => ['nullable', 'integer', 'exists:fuel_types,id'],
            'condition_id' => ['required', 'integer', 'exists:conditions,id'],
            'region_id' => ['required', 'integer', 'exists:regions,id'],
            /** Must belong to the selected region. */
            'city_id' => [
                'required', 'integer',
                Rule::exists('cities', 'id')->where('region_id', $this->integer('region_id')),
            ],

            'description' => ['nullable', 'string', 'max:5000'],
            /** @example 2018 */
            'year' => ['required', 'integer', 'min:1900', 'max:'.((int) date('Y') + 1)],
            /**
             * Kilometres.
             *
             * @example 85000
             */
            'mileage' => ['required', 'integer', 'min:0', 'max:2000000'],
            /** @example WVWZZZ1KZAW123456 */
            'vin' => ['nullable', 'string', 'regex:'.self::VIN_REGEX],

            /**
             * Whole currency units.
             *
             * @example 15500
             */
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            /** Defaults to USD. */
            'currency' => ['sometimes', Rule::enum(Currency::class)],
            'is_negotiable' => ['sometimes', 'boolean'],
            'is_exchange_possible' => ['sometimes', 'boolean'],

            /**
             * Horsepower.
             *
             * @example 150
             */
            'engine_power' => ['nullable', 'integer', 'min:1', 'max:2000'],
            /**
             * Cubic centimetres; leave empty for electric vehicles.
             *
             * @example 1998
             */
            'engine_volume' => ['nullable', 'integer', 'min:50', 'max:20000'],
            'emission_standard' => ['nullable', Rule::enum(EmissionStandard::class)],
            'drive_type' => ['nullable', Rule::enum(DriveType::class)],
            'doors' => ['nullable', 'integer', 'min:1', 'max:9'],
            'color' => ['nullable', Rule::enum(Color::class)],

            /**
             * Authors may set draft, active, sold or archived; admins may set any status.
             * On create it defaults to "active" (publish); with moderation enabled "active" becomes "pending".
             */
            'status' => ['sometimes', Rule::in(array_map(fn (PostStatus $s) => $s->value, $statuses))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vin.regex' => 'The VIN must be 17 characters (letters I, O and Q are not allowed).',
            'vehicle_model_id.exists' => 'The selected model does not belong to the selected brand and vehicle type.',
            'body_type_id.exists' => 'The selected body type does not belong to the selected vehicle type.',
            'city_id.exists' => 'The selected city does not belong to the selected region.',
        ];
    }
}
