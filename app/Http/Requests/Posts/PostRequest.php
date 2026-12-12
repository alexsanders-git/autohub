<?php

namespace App\Http\Requests\Posts;

use App\Enums\Color;
use App\Enums\Currency;
use App\Enums\DriveType;
use App\Enums\EmissionStandard;
use App\Enums\PostStatus;
use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Create (POST) and update (PATCH) a post.
 *
 * On update only the changed fields are sent: the missing ones are taken from the post
 * before validation, so dependent pairs (model -> brand and type, body type -> type,
 * city -> region) are always checked against the resulting post.
 */
class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $post = $this->routePost();

        return $post
            ? $this->user()->can('update', $post)
            : $this->user()->can('create', Post::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('vin')) {
            $this->merge(['vin' => str_replace(' ', '', (string) $this->input('vin'))]);
        }

        $post = $this->routePost();

        if ($post) {
            $current = Arr::only($post->getAttributes(), array_diff($post->getFillable(), ['user_id']));
            $this->merge(array_merge($current, $this->all()));
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /**
             * Vehicle type id (`GET /vehicle-types`).
             *
             * @example 1
             */
            'vehicle_type_id' => ['required', 'integer', Rule::exists('vehicle_types', 'id')],
            /**
             * Brand id (`GET /brands?vehicle_type=`).
             *
             * @example 12
             */
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')],
            /**
             * Model id of the selected brand and vehicle type (`GET /brands/{brand}/models?vehicle_type=`).
             *
             * @example 140
             */
            'vehicle_model_id' => ['required', 'integer', Rule::exists('vehicle_models', 'id')
                ->where('brand_id', $this->input('brand_id'))
                ->where('vehicle_type_id', $this->input('vehicle_type_id'))],
            /** Body type id of the selected vehicle type (`GET /vehicle-types/{type}/body-types`). */
            'body_type_id' => ['nullable', 'integer', Rule::exists('body_types', 'id')
                ->where('vehicle_type_id', $this->input('vehicle_type_id'))],
            /** Ids from `GET /specifications`. */
            'transmission_id' => ['nullable', 'integer', Rule::exists('transmissions', 'id')],
            'fuel_type_id' => ['nullable', 'integer', Rule::exists('fuel_types', 'id')],
            'condition_id' => ['required', 'integer', Rule::exists('conditions', 'id')],
            /** Region id (`GET /regions`). */
            'region_id' => ['required', 'integer', Rule::exists('regions', 'id')],
            /** City id of the selected region. */
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('region_id', $this->input('region_id'))],

            /** @example 2019 */
            'year' => ['required', 'integer', 'min:1900', 'max:'.((int) date('Y') + 1)],
            /**
             * Kilometres.
             *
             * @example 85000
             */
            'mileage' => ['required', 'integer', 'min:0', 'max:2000000'],
            /**
             * 17 characters, letters I, O and Q are not allowed. Spaces are stripped, stored uppercase.
             *
             * @example JTDBT4K30A1234567
             */
            'vin' => ['nullable', 'string', 'regex:'.Post::VIN_REGEX],
            'description' => ['nullable', 'string', 'max:5000'],

            /**
             * Whole units of the currency.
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
             * @example 181
             */
            'engine_power' => ['nullable', 'integer', 'min:1', 'max:2000'],
            /**
             * Cubic centimetres; empty for electric vehicles.
             *
             * @example 2494
             */
            'engine_volume' => ['nullable', 'integer', 'min:50', 'max:20000'],
            /** Values from `GET /specifications`. */
            'emission_standard' => ['nullable', Rule::enum(EmissionStandard::class)],
            'drive_type' => ['nullable', Rule::enum(DriveType::class)],
            'doors' => ['nullable', 'integer', 'min:1', 'max:9'],
            'color' => ['nullable', Rule::enum(Color::class)],

            /**
             * `active` publishes the post (or sends it to moderation when it is enabled; the response
             * then shows `pending`), `draft` saves it hidden, `sold` and `archived` hide it.
             * Defaults to `active` on create; on update the status changes only when sent.
             *
             * @example active
             */
            'status' => ['sometimes', Rule::enum(PostStatus::class)->only(PostStatus::authorSelectable())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vehicle_model_id.exists' => 'The model does not belong to the selected brand and vehicle type.',
            'body_type_id.exists' => 'The body type does not belong to the selected vehicle type.',
            'city_id.exists' => 'The city does not belong to the selected region.',
            'vin.regex' => 'The VIN must be 17 characters (letters I, O and Q are not allowed).',
        ];
    }

    /**
     * Attributes for Post::fill() (status is applied separately through PostStatusService).
     *
     * @return array<string, mixed>
     */
    public function postAttributes(): array
    {
        return Arr::except($this->validated(), ['status']);
    }

    public function status(): ?PostStatus
    {
        return $this->has('status') ? PostStatus::from($this->input('status')) : null;
    }

    /**
     * The post being updated; null on create.
     */
    private function routePost(): ?Post
    {
        $post = $this->route('post');

        return $post instanceof Post ? $post : null;
    }
}
